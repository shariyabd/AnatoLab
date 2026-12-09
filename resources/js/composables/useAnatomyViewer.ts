/**
 * The single bridge between Vue and the 3D viewer.
 *
 * `resources/js/anatomy/` is a standalone library that imports no framework and
 * never fetches. This file is the **only** place in `resources/js` allowed to
 * import from it (docs/architecture.md §5.1, docs/engineering.md invariant 3).
 * Pages get the viewer through this composable and nothing else.
 *
 * Two rules shape the code below:
 *
 * - **Three.js objects are never made reactive.** The viewer instance lives in a
 *   plain closure variable, not a `ref`. Wrapping a scene graph in a Vue proxy
 *   means every matrix write goes through a Proxy trap sixty times a second —
 *   a known performance disaster (docs/architecture.md §5.1, invariant 6).
 *   Only plain, serialisable state is exposed reactively.
 * - **Disposal on every unmount path.** `onBeforeUnmount` and `onScopeDispose`
 *   both fire the same idempotent teardown, so a component destroyed by a
 *   keep-alive eviction or a failed setup frees its GPU resources too
 *   (docs/architecture.md §5.4 rule 6).
 */

import { onBeforeUnmount, onMounted, onScopeDispose, ref, shallowRef, watch, type Ref } from 'vue'
import { AnatomyViewer, GUIDED_TOUR_ID } from '@/anatomy'
import { PATHOLOGY_PRESET_KEYS } from '@/anatomy/pathology'
import type { AnimationStep } from '@/anatomy/animation'
import type { SimulationState } from '@/anatomy/simulation'
import type {
  CameraState,
  CapabilityDegraded,
  CompareModeOptions,
  ConditionOptions,
  ConditionState,
  CrossSectionOptions,
  HighlightTone,
  OrbitTarget,
  OrganDto,
  SectionAxis,
  StructureDto,
  StructureId,
  TraceOptions,
  Unsubscribe,
  ViewerEventMap,
  ViewerEventName,
  ViewerFailureReason,
  ViewerLayer,
  ViewerMode,
  ViewState,
} from '@/anatomy/types'

/**
 * Re-exported so a page can ask for the guided tour by name.
 *
 * The identifier lives in the viewer library and nothing outside this file may
 * import from there (invariant 3). Passing the literal `'tour'` at a call site
 * would put a copy of a viewer constant in a Vue component, which is the drift
 * this bridge exists to prevent.
 */
export { GUIDED_TOUR_ID }

/**
 * The eighteen condition preset keys (handover 19 C5), re-exported for the same
 * reason as `GUIDED_TOUR_ID`: a page may list or validate them, and nothing
 * outside this file may import from the viewer library.
 */
export { PATHOLOGY_PRESET_KEYS }

type EventHandlers = {
  [E in ViewerEventName]?: (payload: ViewerEventMap[E]) => void
}

export interface UseAnatomyViewerOptions {
  /** The element the canvas is appended to. Bound with `ref="…"` on a div. */
  readonly container: Ref<HTMLElement | null>
  /**
   * Loaded on mount and again whenever this changes. A host that also calls
   * `loadOrgan` with the same object in its own watcher does not load twice.
   */
  readonly organ?: Ref<OrganDto | null>
  readonly initialMode?: ViewerMode
  readonly lowPower?: boolean
  /**
   * Forces the reduced-motion branch on. Omitted, the composable reads
   * `prefers-reduced-motion` from the browser — the audited implementation
   * honoured neither and auto-rotated by default (docs/project-context.md §5.1).
   */
  readonly reducedMotion?: boolean
  /** The accessible name of the viewer's structure index, in the page's language. */
  readonly structureIndexLabel?: Ref<string>
  readonly on?: EventHandlers
}

export interface ViewerFailure {
  readonly reason: ViewerFailureReason
  readonly detail: string
}

/** No condition, compare off. `condition:changed` keeps `conditionState` in step. */
const INITIAL_CONDITION: ConditionState = {
  condition: null,
  compare: { enabled: false, split: 0.5 },
}

/** What the viewer starts in; `view:changed` keeps `viewState` in step after that. */
const INITIAL_VIEW: ViewState = {
  layer: 'solid',
  labels: false,
  section: { enabled: false, axis: 'x', offset: 0 },
  autoRotate: false,
}

export function useAnatomyViewer(options: UseAnatomyViewerOptions) {
  // Deliberately not a ref. See the file header.
  let viewer: AnatomyViewer | null = null
  let subscriptions: Unsubscribe[] = []
  let disposed = false
  /**
   * The organ most recently handed to the viewer, and its load. Compared by
   * identity: the organ watch below and a host's own watcher see the same
   * object, and the second call must join the first rather than start another.
   * A new object with the same id — the authoring page after a save — is a
   * real reload, because its structures may have changed.
   */
  let requestedOrgan: OrganDto | null = null
  let pendingLoad: Promise<void> = Promise.resolve()

  const isReady = ref(false)
  const isAvailable = ref(true)
  const isLoading = ref(false)
  const progress = ref(0)
  const failure = ref<ViewerFailure | null>(null)
  const degraded = ref<CapabilityDegraded | null>(null)
  /** `shallowRef`: a DTO is a plain frozen object, and deep-tracking it buys nothing. */
  const selectedStructure = shallowRef<StructureDto | null>(null)
  const hoveredStructure = shallowRef<StructureDto | null>(null)
  const structures = shallowRef<readonly StructureDto[]>([])
  /** Layer, labels, section and auto-rotate, as the viewer actually applied them. */
  const viewState = shallowRef<ViewState>(INITIAL_VIEW)
  const hiddenStructures = shallowRef<readonly StructureId[]>([])
  /** The condition and compare mode as the viewer applied them (handover 19 C5). */
  const conditionState = shallowRef<ConditionState>(INITIAL_CONDITION)

  function prefersReducedMotion(): boolean {
    if (options.reducedMotion !== undefined) return options.reducedMotion
    if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') return false
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches
  }

  function subscribe(): void {
    if (viewer === null) return
    const instance = viewer

    subscriptions.push(
      instance.on('structure:selected', (payload) => {
        selectedStructure.value = payload.structure
        options.on?.['structure:selected']?.(payload)
      }),
      instance.on('structure:hovered', (payload) => {
        hoveredStructure.value = payload.structure
        options.on?.['structure:hovered']?.(payload)
      }),
      instance.on('structure:picked', (payload) => {
        options.on?.['structure:picked']?.(payload)
      }),
      instance.on('organ:loaded', (payload) => {
        isLoading.value = false
        progress.value = 1
        structures.value = payload.organ.structures
        failure.value = null
        options.on?.['organ:loaded']?.(payload)
      }),
      instance.on('load:progress', (payload) => {
        progress.value = payload.total > 0 ? payload.loaded / payload.total : 0
        options.on?.['load:progress']?.(payload)
      }),
      instance.on('load:failed', (payload) => {
        isLoading.value = false
        failure.value = payload
        options.on?.['load:failed']?.(payload)
      }),
      instance.on('webgl:unavailable', (payload) => {
        isAvailable.value = false
        options.on?.['webgl:unavailable']?.(payload)
      }),
      instance.on('capability:degraded', (payload) => {
        degraded.value = payload
        options.on?.['capability:degraded']?.(payload)
      }),
      instance.on('author:point', (payload) => {
        options.on?.['author:point']?.(payload)
      }),
      instance.on('view:changed', (payload) => {
        viewState.value = payload
        clearDegradedFor(payload)
        options.on?.['view:changed']?.(payload)
      }),
      instance.on('condition:changed', (payload) => {
        conditionState.value = payload
        if (payload.condition === null && degraded.value?.capability === 'condition') {
          degraded.value = null
        }
        options.on?.['condition:changed']?.(payload)
      }),
    )
  }

  /**
   * A degraded notice describes a mode the viewer is in. Once it leaves that
   * mode the notice is stale, and a rail still captioning "wireframe of the
   * whole organ" over a solid organ is the mislabelled control §5.3 exists to
   * prevent.
   */
  function clearDegradedFor(view: ViewState): void {
    const capability = degraded.value?.capability
    if (capability === 'layers' && view.layer !== 'wireframe') degraded.value = null
    if (capability === 'crossSection' && !view.section.enabled) degraded.value = null
  }

  function loadOrgan(organ: OrganDto): Promise<void> {
    if (viewer === null) return Promise.resolve()
    // Already requested and not failed: join that load. A failed one may be
    // retried with the same object.
    if (organ === requestedOrgan && failure.value === null) return pendingLoad

    requestedOrgan = organ
    isLoading.value = true
    progress.value = 0
    failure.value = null
    // Notices belong to the organ that is leaving. The viewer re-announces any
    // that still apply to the new one — a section that carries over, say —
    // before it reports the organ loaded.
    degraded.value = null
    hiddenStructures.value = []
    // The structure list is populated up front, not on `organ:loaded`: it is the
    // text fallback, and it has to be on screen even when the model never
    // arrives (docs/architecture.md §5.4 rule 5, PRD §31).
    structures.value = organ.structures
    pendingLoad = viewer.loadOrgan(organ)
    return pendingLoad
  }

  function teardown(): void {
    if (disposed) return
    disposed = true
    for (const unsubscribe of subscriptions) unsubscribe()
    subscriptions = []
    viewer?.dispose()
    viewer = null
    isReady.value = false
  }

  onMounted(() => {
    const container = options.container.value
    if (container === null) return

    viewer = new AnatomyViewer(container, {
      reducedMotion: prefersReducedMotion(),
      lowPower: options.lowPower ?? false,
      initialMode: options.initialMode ?? 'explore',
    })

    subscribe()
    if (options.structureIndexLabel !== undefined) {
      viewer.setStructureIndexLabel(options.structureIndexLabel.value)
    }
    isAvailable.value = viewer.isAvailable
    isReady.value = true

    const organ = options.organ?.value
    if (organ !== null && organ !== undefined) void loadOrgan(organ)
  })

  // The documented organ watch. Registered here, before any host watcher on
  // the same source, so it runs first and a host that also calls `loadOrgan`
  // joins this load instead of starting a second one.
  if (options.structureIndexLabel !== undefined) {
    watch(options.structureIndexLabel, (label) => viewer?.setStructureIndexLabel(label))
  }

  if (options.organ !== undefined) {
    watch(options.organ, (organ) => {
      if (organ === null || viewer === null) return
      void loadOrgan(organ)
    })
  }

  onBeforeUnmount(teardown)
  onScopeDispose(teardown)

  return {
    // state
    isReady,
    isAvailable,
    isLoading,
    progress,
    failure,
    degraded,
    selectedStructure,
    hoveredStructure,
    structures,
    viewState,
    hiddenStructures,
    conditionState,

    // commands — thin pass-throughs; the viewer owns all 3D state
    loadOrgan,
    prefetchOrgan: (modelUrl: string): void => viewer?.prefetchOrgan(modelUrl),
    selectStructure: (id: StructureId | null): void => viewer?.selectStructure(id),
    highlightStructure: (id: StructureId | null): void => viewer?.highlightStructure(id),
    focusStructure: (id: StructureId): Promise<void> =>
      viewer?.focusStructure(id) ?? Promise.resolve(),
    isolateStructure: (id: StructureId | null): void => {
      viewer?.isolateStructure(id)
      if (id === null && degraded.value?.capability === 'isolate') degraded.value = null
    },
    flashStructure: (id: StructureId, correct: boolean): void =>
      viewer?.flashStructure(id, correct),
    resetView: (): void => viewer?.resetView(),
    zoom: (direction: 1 | -1): void => viewer?.zoom(direction),
    setAutoRotate: (enabled: boolean): void => viewer?.setAutoRotate(enabled),
    setLayer: (layer: ViewerLayer): void => viewer?.setLayer(layer),
    /** `(enabled, { axis, offset })` with a normalised offset, or the original `(enabled, axis, offset)`. */
    setCrossSection: (
      enabled: boolean,
      axisOrOptions?: SectionAxis | CrossSectionOptions,
      offset?: number,
    ): void => viewer?.setCrossSection(enabled, axisOrOptions, offset),
    setLabelsVisible: (visible: boolean): void => viewer?.setLabelsVisible(visible),
    setStructureVisible: (id: StructureId, visible: boolean): void => {
      if (viewer === null) return
      viewer.setStructureVisible(id, visible)
      hiddenStructures.value = viewer.getHiddenStructures()
    },
    getHiddenStructures: (): readonly StructureId[] => viewer?.getHiddenStructures() ?? [],
    setMode: (mode: ViewerMode): void => viewer?.setMode(mode),
    triggerAnimation: async (id: string, steps?: readonly AnimationStep[]): Promise<void> =>
      viewer?.triggerAnimation(id, steps),
    applySimulationState: (state: SimulationState): void => viewer?.applySimulationState(state),
    getStructureScreenPosition: (id: StructureId) => viewer?.getStructureScreenPosition(id) ?? null,

    // Healthy vs unhealthy (handover 19 C5).
    applyCondition: (condition: ConditionOptions): void => viewer?.applyCondition(condition),
    clearCondition: (): void => viewer?.clearCondition(),
    setCompareMode: (compare: CompareModeOptions): void => viewer?.setCompareMode(compare),
    /** A pointer's clientX → compare split 0–1, for dragging the divider handle. */
    compareSplitFromClientX: (clientX: number): number =>
      viewer?.compareSplitFromClientX(clientX) ?? conditionState.value.compare.split,
    /** Divider x in CSS px from the canvas's left edge; null while compare is off. */
    getCompareDividerX: (): number | null => viewer?.getCompareDividerX() ?? null,
    hitsCompareDivider: (clientX: number, tolerance?: number): boolean =>
      viewer?.hitsCompareDivider(clientX, tolerance) ?? false,

    // The AI → 3D command primitives (handover 21). Optional-called so a
    // viewer-shaped stand-in without them degrades to a no-op.
    highlightStructures: (ids: readonly StructureId[], tone: HighlightTone): void =>
      viewer?.highlightStructures?.(ids, tone),
    clearHighlights: (): void => viewer?.clearHighlights?.(),
    frameStructures: (ids: readonly StructureId[]): Promise<void> =>
      viewer?.frameStructures?.(ids) ?? Promise.resolve(),
    orbitTo: (target: OrbitTarget): Promise<void> => viewer?.orbitTo?.(target) ?? Promise.resolve(),
    getCameraState: (): CameraState | null => viewer?.getCameraState?.() ?? null,
    setCameraState: (state: CameraState, options?: { animate?: boolean }): Promise<void> =>
      viewer?.setCameraState?.(state, options) ?? Promise.resolve(),
    tracePath: (ids: readonly StructureId[], options?: TraceOptions): Promise<void> =>
      viewer?.tracePath?.(ids, options) ?? Promise.resolve(),
    clearTrace: (): void => viewer?.clearTrace?.(),
    listAnimations: (): string[] => viewer?.listAnimations?.() ?? [],

    /** Escape hatch for an event the composable does not surface as state. */
    on: <E extends ViewerEventName>(
      event: E,
      handler: (payload: ViewerEventMap[E]) => void,
    ): Unsubscribe => {
      const unsubscribe = viewer?.on(event, handler)
      if (unsubscribe === undefined) return () => undefined
      subscriptions.push(unsubscribe)
      return unsubscribe
    },
  }
}
