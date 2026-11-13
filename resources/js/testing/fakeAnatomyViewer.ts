import { createStructure } from '@/anatomy/testing/fixtures'
import type { SimulationState } from '@/anatomy/simulation'
import type {
  CompareModeOptions,
  ConditionOptions,
  ConditionState,
  CrossSectionOptions,
  OrganDto,
  SectionAxis,
  StructureId,
  Unsubscribe,
  ViewerLayer,
  ViewState,
} from '@/anatomy/types'

/** What `applySimulationState` receives. Aliased so the recorder can name it. */
type SimulationStateLike = SimulationState

/**
 * A stand-in for `AnatomyViewer`, for tests of the code around it.
 *
 * The viewer library has its own suite under `resources/js/anatomy/`. Anything
 * above the bridge — the composable, ViewerStage, a page — wants to assert
 * *wiring*: that the viewer was built once, told the right things, and
 * disposed. Booting Three.js to find that out is slow and makes a WebGL
 * problem look like a Vue problem.
 *
 * Shared rather than copied into each test file so that "what the viewer does
 * when you call this" is described in one place. It mirrors two real
 * behaviours that tests depend on:
 *
 * - `selectStructure` always emits `structure:selected`, including for null.
 * - `loadOrgan` emits `organ:loaded` and does **not** emit a selection change,
 *   which is why the host has to clear selection itself when switching organs.
 * - With `hasHotspots` false, `focusStructure` records the call and emits
 *   nothing. That is the real viewer with no model attached — `structureById`
 *   finds no marker and returns early — and it is the state every organ is in
 *   until real GLBs land (docs/licence-log.md §3).
 * - The handover 18 (C5) view commands — `setLayer`, `setLabelsVisible`,
 *   `setCrossSection`, `setAutoRotate` — emit `view:changed` with the whole
 *   `ViewState`, but only when a value actually changed, as the real viewer
 *   does. `setStructureVisible` keeps a hidden set that `getHiddenStructures`
 *   reads back, and `loadOrgan` clears it (an organ switch resets it).
 * - The handover 19 (C5) condition commands — `applyCondition`,
 *   `clearCondition`, `setCompareMode` — emit `condition:changed` with the whole
 *   `ConditionState`. `applyCondition` resolves no target (the fake has no
 *   model), so `targetMode` is `'whole'` without one and `'structure'` with one;
 *   a seed defaults to 0. `loadOrgan` drops an active condition and says so.
 *   `compareSplitFromClientX` treats the container as 800 px wide from x = 0.
 */
export interface FakeAnatomyViewer {
  readonly container: HTMLElement
  readonly options: { reducedMotion: boolean; lowPower: boolean; initialMode: string }
  readonly calls: string[]
  /** Every applySimulationState payload, in order. See the method for why. */
  readonly simulationStates: SimulationStateLike[]
  disposeCount: number
  isAvailable: boolean
  hasHotspots: boolean
  screenPosition: { x: number; y: number; visible: boolean } | null
  /** The view the fake last reported through `view:changed`. */
  readonly view: ViewState
  /** The condition state the fake last reported through `condition:changed`. */
  readonly conditionState: ConditionState
  emit(event: string, payload: unknown): void
  getHiddenStructures(): readonly StructureId[]
}

/** Every fake constructed since the last `resetFakeViewers()`, in order. */
export const fakeViewers: FakeAnatomyViewer[] = []

export function resetFakeViewers(): void {
  fakeViewers.length = 0
}

/** The most recently constructed fake. Throws rather than returning undefined. */
export function lastFakeViewer(): FakeAnatomyViewer {
  const viewer = fakeViewers.at(-1)
  if (viewer === undefined) throw new Error('No viewer was constructed.')
  return viewer
}

/** The module body for `vi.mock('@/anatomy', …)`. */
export function createFakeAnatomyModule(): { AnatomyViewer: unknown } {
  type Handler = (payload: unknown) => void

  class FakeViewer implements FakeAnatomyViewer {
    readonly handlers = new Map<string, Set<Handler>>()
    readonly calls: string[] = []
    readonly simulationStates: SimulationStateLike[] = []
    disposeCount = 0
    isAvailable = true
    hasHotspots = true
    screenPosition: { x: number; y: number; visible: boolean } | null = {
      x: 120,
      y: 64,
      visible: true,
    }
    view: ViewState = {
      layer: 'solid',
      labels: false,
      section: { enabled: false, axis: 'x', offset: 0 },
      autoRotate: false,
    }
    readonly hidden = new Set<StructureId>()
    conditionState: ConditionState = {
      condition: null,
      compare: { enabled: false, split: 0.5 },
    }

    constructor(
      readonly container: HTMLElement,
      readonly options: { reducedMotion: boolean; lowPower: boolean; initialMode: string },
    ) {
      fakeViewers.push(this)
    }

    on(event: string, handler: Handler): Unsubscribe {
      const set = this.handlers.get(event) ?? new Set<Handler>()
      set.add(handler)
      this.handlers.set(event, set)
      return () => set.delete(handler)
    }

    emit(event: string, payload: unknown): void {
      for (const handler of [...(this.handlers.get(event) ?? [])]) handler(payload)
    }

    /** Emits `view:changed` only when something moved, as the real viewer does. */
    updateView(next: ViewState): void {
      if (JSON.stringify(next) === JSON.stringify(this.view)) return
      this.view = next
      this.emit('view:changed', next)
    }

    async loadOrgan(organ: OrganDto): Promise<void> {
      this.calls.push(`loadOrgan:${organ.slug}`)
      this.hidden.clear()
      if (this.conditionState.condition !== null) {
        this.updateCondition({ ...this.conditionState, condition: null })
      }
      this.emit('organ:loaded', { organ, triangles: 10, loadMs: 1 })
    }

    dispose(): void {
      this.disposeCount += 1
    }

    selectStructure(id: StructureId | null): void {
      this.calls.push(`selectStructure:${String(id)}`)
      this.emit('structure:selected', {
        structure: id === null ? null : createStructure({ id }),
      })
    }

    async focusStructure(id: StructureId): Promise<void> {
      this.calls.push(`focusStructure:${id}`)
      if (!this.hasHotspots) return
      this.selectStructure(id)
    }

    highlightStructure(id: StructureId | null): void {
      this.calls.push(`highlightStructure:${String(id)}`)
    }

    // Added by Handover 07: quiz feedback is a ring on the marker, and the
    // whole point of the assertion is *which* id was rung in *which* colour —
    // a miss flashes the pick red and the answer green
    // (docs/project-context.md §2.4).
    flashStructure(id: StructureId, correct: boolean): void {
      this.calls.push(`flashStructure:${id}:${String(correct)}`)
    }

    isolateStructure(id: StructureId | null): void {
      this.calls.push(`isolateStructure:${String(id)}`)
    }

    prefetchOrgan(modelUrl: string): void {
      this.calls.push(`prefetchOrgan:${modelUrl}`)
    }

    setAutoRotate(enabled: boolean): void {
      this.calls.push(`setAutoRotate:${String(enabled)}`)
      this.updateView({ ...this.view, autoRotate: enabled && !this.options.reducedMotion })
    }

    setLayer(layer: ViewerLayer): void {
      this.calls.push(`setLayer:${layer}`)
      this.updateView({
        ...this.view,
        layer,
        section: { ...this.view.section, enabled: layer === 'section' },
      })
    }

    /** Recorded apart from `calls`, which specs compare as exact sequences. */
    structureIndexLabel: string | null = null

    setStructureIndexLabel(label: string): void {
      this.structureIndexLabel = label
    }

    setLabelsVisible(visible: boolean): void {
      this.calls.push(`setLabelsVisible:${String(visible)}`)
      this.updateView({ ...this.view, labels: visible })
    }

    setStructureVisible(id: StructureId, visible: boolean): void {
      this.calls.push(`setStructureVisible:${id}:${String(visible)}`)
      if (visible) this.hidden.delete(id)
      else this.hidden.add(id)
    }

    getHiddenStructures(): readonly StructureId[] {
      return [...this.hidden]
    }

    /** Both call shapes, recorded as `setCrossSection:<enabled>:<axis>:<offset>`. */
    setCrossSection(
      enabled: boolean,
      axisOrOptions?: SectionAxis | CrossSectionOptions,
      offset?: number,
    ): void {
      const current = this.view.section
      const axis =
        typeof axisOrOptions === 'string' ? axisOrOptions : (axisOrOptions?.axis ?? current.axis)
      const next =
        typeof axisOrOptions === 'string'
          ? (offset ?? 0)
          : (axisOrOptions?.offset ?? current.offset)

      this.calls.push(`setCrossSection:${String(enabled)}:${axis}:${String(next)}`)
      this.updateView({ ...this.view, section: { enabled, axis, offset: next } })
    }

    async triggerAnimation(id: string): Promise<void> {
      this.calls.push(`triggerAnimation:${id}`)
    }

    setMode(mode: string): void {
      this.calls.push(`setMode:${mode}`)
    }

    zoom(direction: number): void {
      this.calls.push(`zoom:${String(direction)}`)
    }

    resetView(): void {
      this.calls.push('resetView')
    }

    // Added by Handover 12. The assertion this exists for is that the server's
    // `visualDirectives` object reaches the viewer *unchanged* — the page maps
    // no key and computes no value — so the payload is recorded whole rather
    // than summarised into the `calls` string list
    // (docs/architecture.md §12).
    applySimulationState(state: SimulationStateLike): void {
      this.calls.push(`applySimulationState:${String(state.visualDirectives.tint ?? 'none')}`)
      this.simulationStates.push(state)
    }

    getStructureScreenPosition(): { x: number; y: number; visible: boolean } | null {
      return this.screenPosition
    }

    updateCondition(next: ConditionState): void {
      this.conditionState = next
      this.emit('condition:changed', next)
    }

    applyCondition(options: ConditionOptions): void {
      const target = options.target ?? null
      this.calls.push(
        `applyCondition:${options.preset}:${String(options.intensity)}:${String(target)}`,
      )
      this.updateCondition({
        ...this.conditionState,
        condition: {
          preset: options.preset,
          intensity: Math.min(1, Math.max(0, options.intensity)),
          target,
          targetMode: target === null ? 'whole' : 'structure',
          seed: options.seed ?? 0,
        },
      })
    }

    clearCondition(): void {
      this.calls.push('clearCondition')
      if (this.conditionState.condition === null) return
      this.updateCondition({ ...this.conditionState, condition: null })
    }

    setCompareMode(options: CompareModeOptions): void {
      const split = Math.min(
        0.98,
        Math.max(0.02, options.split ?? this.conditionState.compare.split),
      )
      this.calls.push(`setCompareMode:${String(options.enabled)}:${String(split)}`)
      const compare = { enabled: options.enabled, split }
      if (JSON.stringify(compare) === JSON.stringify(this.conditionState.compare)) return
      this.updateCondition({ ...this.conditionState, compare })
    }

    getConditionState(): ConditionState {
      return this.conditionState
    }

    compareSplitFromClientX(clientX: number): number {
      return Math.min(0.98, Math.max(0.02, clientX / 800))
    }

    getCompareDividerX(): number | null {
      const { enabled, split } = this.conditionState.compare
      return enabled ? split * 800 : null
    }

    hitsCompareDivider(clientX: number, tolerance = 14): boolean {
      const x = this.getCompareDividerX()
      return x !== null && Math.abs(clientX - x) <= tolerance
    }
  }

  return { AnatomyViewer: FakeViewer }
}
