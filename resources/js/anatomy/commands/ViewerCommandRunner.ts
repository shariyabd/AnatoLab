/**
 * The only code path from a tutor's requested actions to the viewer
 * (handover 21; final PRD program §2 rule 5).
 *
 * Framework-free, like the rest of `resources/js/anatomy/`: it gets the viewer
 * and the loaded organ's structure ids as arguments and never fetches.
 *
 * `run` executes actions one at a time, awaiting the ones that move the camera
 * or draw a path, so "focus, then trace" reads as a sequence rather than a
 * blur. Each action is re-validated (`actionGuards`) and every structure id is
 * checked against the organ on stage; anything that fails is skipped with a
 * reason, never thrown. An `AbortSignal` cancels the run between actions or
 * mid-await, and a cancelled trace is cleared rather than left half drawn.
 */

import type {
  CameraPreset,
  HighlightTone,
  OrbitTarget,
  RunReport,
  StructureId,
  TraceOptions,
  ViewerAction,
  ViewerCommandPrimitives,
  ViewerLayer,
} from '../types'
import { MIN_TRACE, guardAction, type SkipReason } from './actionGuards'

/** What the runner needs from a viewer: the core commands plus the handover 21 primitives. */
export interface CommandViewer extends ViewerCommandPrimitives {
  focusStructure(id: StructureId): Promise<void>
  isolateStructure(id: StructureId | null): void
  setLayer(layer: ViewerLayer): void
  setStructureVisible(id: StructureId, visible: boolean): void
  triggerAnimation(animationId: string): Promise<void>
}

/** Actions the viewer cannot perform itself; the host implements them (22, 35). */
export interface RunnerHooks {
  onCompare?(ids: readonly [StructureId, StructureId]): void | Promise<void>
  onRelate?(id: StructureId): void | Promise<void>
  /** Offer only: a hook must never navigate on its own. */
  onSimulate?(slug: string): void | Promise<void>
}

export interface RunnerContext {
  /** The loaded organ's structure ids. Omitted, ids are not re-checked here. */
  readonly structureIds?: () => Iterable<StructureId>
}

export interface RunOptions {
  readonly signal?: AbortSignal
}

type Outcome = 'done' | SkipReason

const CANCELLED = Symbol('cancelled')

export class ViewerCommandRunner {
  readonly #viewer: CommandViewer
  readonly #hooks: RunnerHooks
  readonly #context: RunnerContext

  constructor(viewer: CommandViewer, hooks: RunnerHooks = {}, context: RunnerContext = {}) {
    this.#viewer = viewer
    this.#hooks = hooks
    this.#context = context
  }

  async run(actions: readonly unknown[], options: RunOptions = {}): Promise<RunReport> {
    const { signal } = options
    const known = this.#knownIds()
    const skipped: { index: number; reason: string }[] = []
    let executed = 0
    let cancelled = false

    // Cleared the moment the run is cancelled, synchronously: a new run that
    // cancelled this one may draw its own trace before this one unwinds, and
    // clearing later would wipe that instead.
    const clearOnAbort = (): void => this.#viewer.clearTrace?.()
    signal?.addEventListener('abort', clearOnAbort, { once: true })

    try {
      cancelled = await this.#runAll(actions, known, signal, skipped, () => {
        executed += 1
      })
    } finally {
      signal?.removeEventListener('abort', clearOnAbort)
    }

    return { executed, skipped, cancelled }
  }

  async #runAll(
    actions: readonly unknown[],
    known: ReadonlySet<StructureId> | null,
    signal: AbortSignal | undefined,
    skipped: { index: number; reason: string }[],
    onExecuted: () => void,
  ): Promise<boolean> {
    let cancelled = false

    for (const [index, raw] of (Array.isArray(actions) ? actions : []).entries()) {
      if (signal?.aborted === true) {
        cancelled = true
        skipped.push({ index, reason: 'cancelled' })
        continue
      }

      const guarded = guardAction(raw)
      if (!guarded.ok) {
        skipped.push({ index, reason: guarded.reason })
        continue
      }

      let outcome: Outcome
      try {
        outcome = await this.#execute(guarded.action, known, signal)
      } catch {
        outcome = 'failed'
      }

      if (outcome === 'cancelled') {
        cancelled = true
        skipped.push({ index, reason: 'cancelled' })
      } else if (outcome === 'done') {
        onExecuted()
      } else {
        skipped.push({ index, reason: outcome })
      }
    }

    return cancelled
  }

  #knownIds(): ReadonlySet<StructureId> | null {
    const source = this.#context.structureIds
    return source === undefined ? null : new Set(source())
  }

  async #execute(
    action: ViewerAction,
    known: ReadonlySet<StructureId> | null,
    signal: AbortSignal | undefined,
  ): Promise<Outcome> {
    const has = (id: StructureId): boolean => known === null || known.has(id)
    const viewer = this.#viewer

    switch (action.type) {
      case 'focus':
        if (!has(action.structureId)) return 'unknown-structure'
        return this.#await(viewer.focusStructure(action.structureId), signal)

      case 'highlight': {
        const ids = action.structureIds.filter(has)
        if (ids.length === 0) return 'unknown-structure'
        if (viewer.highlightStructures === undefined) return 'unsupported'
        viewer.highlightStructures(ids, action.tone ?? ('primary' satisfies HighlightTone))
        return 'done'
      }

      case 'isolate':
        if (!has(action.structureId)) return 'unknown-structure'
        viewer.isolateStructure(action.structureId)
        return 'done'

      case 'clear':
        viewer.clearHighlights?.()
        viewer.clearTrace?.()
        viewer.isolateStructure(null)
        return 'done'

      case 'camera':
        return this.#orbit({ preset: action.preset satisfies CameraPreset }, signal)

      case 'rotate':
        return this.#orbit({ yaw: action.yaw, pitch: action.pitch }, signal)

      case 'layer':
        viewer.setLayer(action.layer)
        return 'done'

      case 'visibility':
        if (!has(action.structureId)) return 'unknown-structure'
        viewer.setStructureVisible(action.structureId, action.visible)
        return 'done'

      case 'animate': {
        const available = viewer.listAnimations?.() ?? []
        if (!available.includes(action.animationId)) return 'unknown-animation'
        return this.#await(viewer.triggerAnimation(action.animationId), signal)
      }

      case 'trace': {
        const ids = action.structureIds.filter(has)
        if (ids.length < MIN_TRACE) return 'unknown-structure'
        if (viewer.tracePath === undefined) return 'unsupported'
        const options: TraceOptions = {}
        return this.#await(viewer.tracePath(ids, options), signal)
      }

      case 'compare': {
        const [a, b] = action.structureIds
        if (!has(a) || !has(b)) return 'unknown-structure'
        if (this.#hooks.onCompare === undefined) return 'hook-unavailable'
        return this.#await(this.#hooks.onCompare([a, b]), signal)
      }

      case 'relate':
        if (!has(action.structureId)) return 'unknown-structure'
        if (this.#hooks.onRelate === undefined) return 'hook-unavailable'
        return this.#await(this.#hooks.onRelate(action.structureId), signal)

      case 'simulate':
        if (this.#hooks.onSimulate === undefined) return 'hook-unavailable'
        return this.#await(this.#hooks.onSimulate(action.simulationSlug), signal)
    }
  }

  #orbit(target: OrbitTarget, signal: AbortSignal | undefined): Promise<Outcome> {
    if (this.#viewer.orbitTo === undefined) return Promise.resolve('unsupported')
    return this.#await(this.#viewer.orbitTo(target), signal)
  }

  /** Waits for `work`, or for the signal to abort, whichever comes first. */
  async #await(work: void | Promise<void>, signal: AbortSignal | undefined): Promise<Outcome> {
    if (!(work instanceof Promise)) return 'done'
    if (signal === undefined) {
      await work
      return 'done'
    }
    if (signal.aborted) return 'cancelled'

    let detach = (): void => undefined
    const aborted = new Promise<typeof CANCELLED>((resolve) => {
      const onAbort = (): void => resolve(CANCELLED)
      signal.addEventListener('abort', onAbort, { once: true })
      detach = () => signal.removeEventListener('abort', onAbort)
    })

    try {
      const result = await Promise.race([work.then(() => 'done' as const), aborted])
      return result === CANCELLED ? 'cancelled' : 'done'
    } finally {
      detach()
    }
  }
}
