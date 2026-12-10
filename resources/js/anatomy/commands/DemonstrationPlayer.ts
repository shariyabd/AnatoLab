/**
 * Plays a "Show me" demonstration script through injected ports
 * (handover 30, program §4.9). Handovers 31 and 32 reuse it unchanged.
 *
 * Framework-free: it imports only `../types` and `./demonstration`, never
 * reaches the network and never touches speech synthesis. Viewer actions go
 * through the executor port (the host's `useViewerCommands`, so the tutor and
 * a demonstration share one channel and one `ViewerCommandRunner`); text goes
 * through the narrator port, which owns all timing. The player itself only
 * awaits promises — no animation frames, no intervals — so the viewer's
 * render-on-demand loop is untouched.
 *
 * Rules:
 * - an `action` step runs its actions and its narration concurrently and is
 *   done when both settle; an `explain` step only narrates;
 * - `pause` and `predict` steps narrate, then wait for `continue()` (without
 *   handover 28 a `predict` step is exactly a pause);
 * - every action step starts with `clear`, so jumping to an action step needs
 *   no history; jumping to any other step first re-runs, silently, the
 *   nearest action step before it so the view matches;
 * - `exit()` clears the model and restores the camera captured at `play()`.
 */

import type { CameraState, RunReport } from '../types'
import type {
  DemonstrationCamera,
  DemonstrationEvent,
  DemonstrationEventMap,
  DemonstrationExecutor,
  DemonstrationNarrator,
  DemonstrationScript,
  DemonstrationState,
  DemonstrationStep,
  Unsubscribe,
} from './demonstration'

export interface DemonstrationPlayerOptions {
  readonly executor: DemonstrationExecutor
  readonly narrator: DemonstrationNarrator
  readonly camera?: DemonstrationCamera
}

type Listener<E extends DemonstrationEvent> = (payload: DemonstrationEventMap[E]) => void

const CLEAR = [{ type: 'clear' }] as const

export class DemonstrationPlayer {
  readonly #script: DemonstrationScript
  readonly #executor: DemonstrationExecutor
  readonly #narrator: DemonstrationNarrator
  readonly #camera: DemonstrationCamera | null
  readonly #listeners = new Map<DemonstrationEvent, Set<Listener<DemonstrationEvent>>>()

  #state: DemonstrationState = 'idle'
  #index = 0
  /** Bumped by every jump, exit and dispose; a step run from an older generation stops. */
  #generation = 0
  #abort: AbortController | null = null
  /** The current step has finished while the player was paused. */
  #stepDone = false
  readonly #seen = new Set<number>()
  #savedCamera: CameraState | null = null
  #disposed = false

  constructor(script: DemonstrationScript, options: DemonstrationPlayerOptions) {
    this.#script = script
    this.#executor = options.executor
    this.#narrator = options.narrator
    this.#camera = options.camera ?? null
  }

  get state(): DemonstrationState {
    return this.#state
  }

  get index(): number {
    return this.#index
  }

  get total(): number {
    return this.#script.steps.length
  }

  on<E extends DemonstrationEvent>(event: E, fn: Listener<E>): Unsubscribe {
    let set = this.#listeners.get(event)
    if (set === undefined) {
      set = new Set()
      this.#listeners.set(event, set)
    }
    set.add(fn as Listener<DemonstrationEvent>)

    return () => {
      set.delete(fn as Listener<DemonstrationEvent>)
    }
  }

  /** Starts from the first step; resumes when paused; continues when waiting. */
  play(): void {
    if (this.#disposed || this.total === 0) return

    if (this.#state === 'paused') {
      this.resume()
      return
    }

    if (this.#state === 'waiting') {
      this.continue()
      return
    }

    if (this.#state === 'playing') return

    this.#begin()
    void this.#runStep(0)
  }

  pause(): void {
    if (this.#state !== 'playing') return
    this.#setState('paused')
    this.#narrator.pause()
  }

  resume(): void {
    if (this.#state !== 'paused') return
    this.#setState('playing')
    this.#narrator.resume()

    if (this.#stepDone) this.#afterStep(this.#index)
  }

  next(): void {
    this.goTo(this.#index + 1)
  }

  previous(): void {
    // At the first step, "previous" restarts it.
    this.goTo(Math.max(0, this.#index - 1))
  }

  goTo(index: number): void {
    if (this.#disposed || this.total === 0) return
    const target = Math.max(0, Math.min(this.total - 1, Math.trunc(index)))

    this.#interrupt()
    if (this.#state === 'idle' || this.#state === 'ended') this.#begin()
    else this.#setState('playing')

    void this.#jumpTo(target)
  }

  /** Leaves a `pause` or `predict` step. */
  continue(): void {
    if (this.#state !== 'waiting') return
    this.#setState('playing')
    this.#advance()
  }

  /** Stops, clears the model, and puts the camera back where it was. */
  async exit(): Promise<void> {
    if (this.#disposed) return
    this.#interrupt()
    this.#index = 0
    this.#stepDone = false
    this.#setState('idle')

    const saved = this.#savedCamera
    this.#savedCamera = null

    try {
      await this.#executor.run(CLEAR)
    } catch {
      // The model may already be gone; the camera restore still runs.
    }

    if (saved !== null && this.#camera !== null) {
      try {
        await this.#camera.set(saved)
      } catch {
        // Nothing to restore onto.
      }
    }
  }

  /** Stops everything and drops all listeners; the player is unusable after. */
  dispose(): void {
    if (this.#disposed) return
    this.#interrupt()
    this.#disposed = true
    this.#state = 'idle'
    this.#listeners.clear()
  }

  // ------------------------------------------------------------------ steps

  #begin(): void {
    this.#seen.clear()
    this.#savedCamera = this.#camera?.get() ?? null
    this.#setState('playing')
  }

  #interrupt(): void {
    this.#generation += 1
    this.#abort?.abort()
    this.#abort = null
    this.#executor.cancel()
    this.#narrator.stop()
  }

  async #jumpTo(target: number): Promise<void> {
    const generation = this.#generation
    const step = this.#script.steps[target]

    if (step !== undefined && !isAction(step)) {
      const prelude = this.#nearestActionBefore(target)
      if (prelude !== null) {
        await this.#execute(prelude.actions ?? [])
        if (generation !== this.#generation) return
      }
    }

    await this.#runStep(target, generation)
  }

  async #runStep(index: number, generation = ++this.#generation): Promise<void> {
    const step = this.#script.steps[index]
    if (step === undefined) return

    this.#abort?.abort()
    const abort = new AbortController()
    this.#abort = abort
    this.#index = index
    this.#stepDone = false
    this.#seen.add(index)
    this.#emit('step', { index, step })

    const text = step.text?.trim() ?? ''
    const narration = text === '' ? Promise.resolve() : this.#say(text, abort.signal)
    const run = isAction(step) ? this.#execute(step.actions ?? []) : Promise.resolve(null)

    const [report] = await Promise.all([run, narration])
    if (generation !== this.#generation) return

    if (report !== null && !report.cancelled && report.skipped.length > 0) {
      this.#emit('skipped', { index, report })
    }

    this.#stepDone = true
    if (this.#state === 'playing') this.#afterStep(index)
  }

  #afterStep(index: number): void {
    const step = this.#script.steps[index]
    if (step === undefined) return

    if (step.kind === 'pause' || step.kind === 'predict') {
      this.#stepDone = false
      this.#setState('waiting')
      this.#emit('waiting', {
        index,
        kind: step.kind,
        ...(step.predictionSlug === undefined ? {} : { predictionSlug: step.predictionSlug }),
      })
      return
    }

    this.#advance()
  }

  #advance(): void {
    const nextIndex = this.#index + 1

    if (nextIndex < this.total) {
      void this.#runStep(nextIndex)
      return
    }

    this.#stepDone = false
    this.#setState('ended')
    this.#emit('ended', { stepsSeen: this.#seen.size })
  }

  #nearestActionBefore(index: number): DemonstrationStep | null {
    for (let i = index - 1; i >= 0; i--) {
      const step = this.#script.steps[i]
      if (step !== undefined && isAction(step)) return step
    }

    return null
  }

  async #execute(actions: readonly unknown[]): Promise<RunReport | null> {
    if (actions.length === 0) return null

    try {
      return await this.#executor.run(actions)
    } catch {
      return null
    }
  }

  async #say(text: string, signal: AbortSignal): Promise<void> {
    try {
      await this.#narrator.say(text, signal)
    } catch {
      // A narrator never rejects by contract; if one does, the step still ends.
    }
  }

  // ------------------------------------------------------------------ events

  #setState(state: DemonstrationState): void {
    if (this.#state === state) return
    this.#state = state
    this.#emit('state', { state })
  }

  #emit<E extends DemonstrationEvent>(event: E, payload: DemonstrationEventMap[E]): void {
    const listeners = this.#listeners.get(event)
    if (listeners === undefined) return

    for (const listener of [...listeners]) {
      ;(listener as Listener<E>)(payload)
    }
  }
}

function isAction(step: DemonstrationStep): boolean {
  return step.kind === 'action' && (step.actions?.length ?? 0) > 0
}
