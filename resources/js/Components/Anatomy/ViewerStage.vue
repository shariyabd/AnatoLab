<script setup lang="ts">
import {
  computed,
  nextTick,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
  shallowRef,
  watch,
} from 'vue'
import { useAnatomyViewer } from '@/composables/useAnatomyViewer'
import StructureCallout from '@/Components/Explore/StructureCallout.vue'
import { useStageI18n } from './useStageI18n'
import type {
  CapabilityDegraded,
  OrganDto,
  StructureDto,
  StructureId,
  ViewerLayer,
  ViewState,
} from '@/types/explore'

/**
 * THE VIEWER MOUNT. Read this before wiring the viewer into a new page.
 *
 * Handovers 06, 07, 09 and 12 all put a 3D viewer on a page. They reuse this
 * component rather than repeating it: pass an `organ` and a `mode`, drive it
 * through the exposed commands, and put lane-specific chrome in the `overlay`
 * slot. Five rules make it work, and all five are load-bearing.
 *
 * 1. **`useAnatomyViewer` is the only bridge.** Nothing else in `resources/js`
 *    imports from `resources/js/anatomy/` (invariant 3, docs/architecture.md
 *    §5.1). This file imports the composable and, type-only, the DTO shapes.
 *
 * 2. **The container element has no Vue children.** `#surface` is empty and
 *    stays empty. The viewer appends its canvas and its own DOM into it, and
 *    Vue's patcher must never be asked to reconcile a subtree it did not
 *    render. Every other element here is a *sibling* of the container.
 *
 * 3. **No Three.js object is reactive.** The composable keeps the viewer in a
 *    closure variable, and nothing below puts a scene, camera, or material in
 *    a `ref` (docs/engineering.md §4). The `shallowRef`s here hold plain DTOs.
 *
 * 4. **The callout is positioned imperatively.** Its *content* is reactive —
 *    it changes once per selection. Its *position* is written straight to
 *    `style.transform` inside a `requestAnimationFrame` loop, so dragging the
 *    model costs zero Vue re-renders (docs/project-context.md §5.2). The loop
 *    only runs while something is selected.
 *
 * 5. **Disposal is automatic, and switching organs does not remount.** The
 *    composable disposes on `onBeforeUnmount` *and* `onScopeDispose`. Loading
 *    a different organ is a `loadOrgan` call on the live viewer, never a
 *    `v-if` that tears the component down — a remount drops the WebGL context
 *    and re-pays for it (docs/architecture.md §5.4 rules 6 and 7).
 */
const props = withDefaults(
  defineProps<{
    /** Null renders the empty state; the viewer is still constructed. */
    organ: OrganDto | null
    mode?: 'explore' | 'quiz' | 'mission' | 'author'
    reducedMotion?: boolean
    /** Hides the callout for lanes that render their own (quiz, mission). */
    showCallout?: boolean
  }>(),
  { mode: 'explore', reducedMotion: false, showCallout: true },
)

const emit = defineEmits<{
  (event: 'selected', structure: StructureDto | null): void
  (event: 'picked', structure: StructureDto): void
  (event: 'loaded', organ: OrganDto): void
}>()

const { t } = useStageI18n()

const root = ref<HTMLElement | null>(null)
const surface = ref<HTMLElement | null>(null)
const calloutAnchor = ref<HTMLElement | null>(null)

/**
 * Local mirrors. `layer` and `autoRotate` are also kept in step with the
 * viewer's own `view:changed`, so a control never shows a state the viewer
 * declined; isolation has no event and stays local.
 */
const autoRotate = ref(false)
const layer = ref<ViewerLayer>('solid')
const isolatedId = shallowRef<StructureId | null>(null)

type Capability = CapabilityDegraded['capability']

/**
 * capability → the viewer's own explanation. Accumulated rather than replaced:
 * `degraded` on the composable holds only the most recent one, and the tool
 * rail annotates each control it applies to (docs/architecture.md §5.3).
 *
 * Pruned by the composable's own clearing rules (handover 18): a notice goes
 * when the composable clears it, when the view it describes is turned off
 * (`view:changed`), when isolation is released, and on an organ switch. Before
 * that fix the record only ever grew, so a caption about wireframe stayed on
 * screen over a solid organ.
 */
const degraded = reactive<Partial<Record<Capability, string>>>({})

function dismissDegraded(capability: Capability): void {
  delete degraded[capability]
}

function clearDegraded(): void {
  for (const capability of Object.keys(degraded) as Capability[]) dismissDegraded(capability)
}

/** The same rules `useAnatomyViewer` applies to its single `degraded` ref. */
function pruneDegraded(view: ViewState): void {
  if (view.layer !== 'wireframe') dismissDegraded('layers')
  if (!view.section.enabled) dismissDegraded('crossSection')
}

const organRef = computed(() => props.organ)

const viewer = useAnatomyViewer({
  container: surface,
  organ: organRef,
  initialMode: props.mode,
  reducedMotion: props.reducedMotion,
  structureIndexLabel: computed(() => t('explore.stage.structure_index')),
  on: {
    'structure:selected': ({ structure }) => emit('selected', structure),
    'structure:picked': ({ structure }) => emit('picked', structure),
    'organ:loaded': ({ organ }) => emit('loaded', organ),
    'capability:degraded': ({ capability, reason }) => {
      degraded[capability] = reason
    },
    'view:changed': (view) => {
      layer.value = view.layer
      autoRotate.value = view.autoRotate
      pruneDegraded(view)
    },
  },
})

// The composable nulls its notice when it no longer applies; the notice it
// held goes from the record too.
watch(viewer.degraded, (next, previous) => {
  if (next === null && previous !== null) dismissDegraded(previous.capability)
})

/**
 * Destructured so the template reads `selectedStructure` rather than
 * `viewer.selectedStructure.value`: Vue unwraps a ref that is a top-level
 * setup binding, but not one reached through a property access.
 */
const {
  isAvailable,
  isLoading,
  progress,
  failure,
  selectedStructure,
  viewState,
  hiddenStructures,
  conditionState,
} = viewer

/** The load failure in the reader's language; the viewer's own detail is English. */
const failureText = computed(() =>
  failure.value === null
    ? ''
    : t(`explore.stage.failed.${failure.value.reason.replace(/-/g, '_')}`),
)

// ------------------------------------------------------ healthy vs unhealthy

/**
 * Where the compare divider sits, in CSS px from the stage's left edge, or
 * null while compare is off or no condition shows. Re-read from the viewer
 * whenever the split changes and whenever the stage resizes — the divider is
 * a fraction of the canvas, so a resize moves it.
 */
const compareDividerX = ref<number | null>(null)

function measureDivider(): void {
  const state = conditionState.value
  compareDividerX.value =
    state.compare.enabled && state.condition !== null ? viewer.getCompareDividerX() : null
}

watch(conditionState, measureDivider)

let stageObserver: ResizeObserver | null = null

onMounted(() => {
  if (typeof ResizeObserver === 'undefined' || root.value === null) return
  stageObserver = new ResizeObserver(measureDivider)
  stageObserver.observe(root.value)
})

onBeforeUnmount(() => stageObserver?.disconnect())

/** Drag handler for the divider: a pointer's clientX becomes the split. */
function dragCompareTo(clientX: number): void {
  viewer.setCompareMode({ enabled: true, split: viewer.compareSplitFromClientX(clientX) })
}

/** Keyboard nudge for the divider, in split units (0–1). */
function nudgeCompare(delta: number): void {
  const split = conditionState.value.compare.split
  viewer.setCompareMode({ enabled: true, split: Math.min(0.98, Math.max(0.02, split + delta)) })
}

const labelsVisible = computed(() => viewState.value.labels)
const section = computed(() => viewState.value.section)

/**
 * Organ switching.
 *
 * Not `immediate`: the composable already loads whatever `organ` held at
 * mount. Selection is cleared first and explicitly — `loadOrgan` resets the
 * viewer's internal selection without emitting, so without this the callout
 * would keep describing a structure from the organ that just left the screen.
 */
watch(
  () => props.organ,
  (organ) => {
    viewer.selectStructure(null)
    isolatedId.value = null
    // Notices belong to the organ that is leaving. The viewer re-announces the
    // ones that still apply once the new organ has loaded.
    clearDegraded()

    if (organ === null) return
    void viewer.loadOrgan(organ)
  },
)

watch(
  () => props.mode,
  (mode) => viewer.setMode(mode),
)

/**
 * The viewer honours reduced motion at construction, and refuses auto-rotate
 * outright while it is set. Mirror that in local state so the rail does not
 * show a control as on when the viewer has declined it.
 */
watch(
  () => props.reducedMotion,
  (reduced) => {
    if (!reduced) return
    autoRotate.value = false
    viewer.setAutoRotate(false)
  },
)

// ---------------------------------------------------------------- commands

function setAutoRotate(enabled: boolean): void {
  autoRotate.value = enabled && !props.reducedMotion
  viewer.setAutoRotate(autoRotate.value)
}

function setLayer(next: ViewerLayer): void {
  layer.value = next
  viewer.setLayer(next)
}

function toggleIsolate(id: StructureId | null): void {
  const next = isolatedId.value === null && id !== null ? id : null
  isolatedId.value = next
  viewer.isolateStructure(next)
  if (next === null) dismissDegraded('isolate')
}

/** Isolate exactly `id` (or nothing), keeping the rail's state in step — for the tutor's commands. */
function isolateStructure(id: StructureId | null): void {
  isolatedId.value = id
  viewer.isolateStructure(id)
  if (id === null) dismissDegraded('isolate')
}

function showAllStructures(): void {
  for (const id of [...hiddenStructures.value]) viewer.setStructureVisible(id, true)
}

// ------------------------------------------------------------- fullscreen

/**
 * Fullscreen on the stage itself, not the document: the overlay slot (the
 * rail, the notes) is inside it, so the controls come along. Hidden, not
 * disabled, where the API is missing — iPhone Safari has no element
 * fullscreen at all.
 */
const canFullscreen = ref(false)
const isFullscreen = ref(false)

function onFullscreenChange(): void {
  isFullscreen.value = root.value !== null && document.fullscreenElement === root.value
}

onMounted(() => {
  canFullscreen.value =
    typeof document !== 'undefined' &&
    document.fullscreenEnabled === true &&
    typeof root.value?.requestFullscreen === 'function'
  document.addEventListener('fullscreenchange', onFullscreenChange)
})

onBeforeUnmount(() => {
  document.removeEventListener('fullscreenchange', onFullscreenChange)
})

async function toggleFullscreen(): Promise<void> {
  if (!canFullscreen.value || root.value === null) return

  try {
    if (document.fullscreenElement === root.value) await document.exitFullscreen()
    else await root.value.requestFullscreen()
  } catch {
    // Refused (no user gesture, or a permissions policy). Nothing changed, and
    // `fullscreenchange` did not fire, so the control still tells the truth.
  }
}

// -------------------------------------------------- imperative callout loop

let frame: number | null = null
let lastX = Number.NaN
let lastY = Number.NaN

function stopTracking(): void {
  if (frame === null) return
  cancelAnimationFrame(frame)
  frame = null
}

const CALLOUT_MARGIN = 8

/**
 * The card sits above its marker, centred on it. Near an edge of the stage
 * (a marker at the top of a phone-sized stage, say) that would clip it behind
 * the stage's rounded overflow, so it is slid sideways to stay inside and
 * flipped below the marker when there is no room above. Style writes only,
 * like the rest of the tracking loop; a stage too small to hold the card is
 * left alone rather than fought with.
 */
function keepInsideStage(anchor: HTMLElement, x: number, y: number): { x: number } {
  const card = anchor.firstElementChild as HTMLElement | null
  const stageElement = root.value
  if (card === null || stageElement === null) return { x }

  const width = stageElement.clientWidth
  const cardWidth = card.offsetWidth
  const cardHeight = card.offsetHeight
  if (cardWidth === 0 || width < cardWidth + CALLOUT_MARGIN * 2) return { x }

  const half = cardWidth / 2
  const clampedX = Math.min(Math.max(x, half + CALLOUT_MARGIN), width - half - CALLOUT_MARGIN)
  const below = y - cardHeight < CALLOUT_MARGIN

  card.style.translate = below ? '-50% 0' : ''
  card.style.paddingTop = below ? '1rem' : ''
  card.style.paddingBottom = below ? '0' : ''
  // The leader line points at the marker, so it goes on top when flipped.
  const column = card.firstElementChild as HTMLElement | null
  if (column !== null) column.style.flexDirection = below ? 'column-reverse' : ''

  return { x: clampedX }
}

/**
 * One projection and, when it moved, one style write. No reactive state is
 * touched, so this never schedules a Vue update — which is the entire reason
 * the callout is not simply bound to a reactive `x`/`y` pair.
 */
function trackCallout(): void {
  const anchor = calloutAnchor.value
  const structure = viewer.selectedStructure.value

  if (anchor === null || structure === null) {
    stopTracking()
    return
  }

  const point = viewer.getStructureScreenPosition(structure.id)

  if (point === null) {
    anchor.style.opacity = '0'
  } else {
    if (point.x !== lastX || point.y !== lastY) {
      const placed = keepInsideStage(anchor, point.x, point.y)
      anchor.style.transform = `translate3d(${String(placed.x)}px, ${String(point.y)}px, 0)`
      lastX = point.x
      lastY = point.y
    }

    // Behind the camera or on the far side of the organ: dimmed rather than
    // removed, so the card does not flicker in and out as the model turns.
    // Only slightly — the card sits over the model, and at a third opacity its
    // text and the tissue under it bled into each other and neither could be
    // read. Many BodyParts3D anchors are centroids inside their structure and
    // report "not visible" from every angle, so this is the common case there.
    anchor.style.opacity = point.visible ? '1' : '0.9'
  }

  frame = requestAnimationFrame(trackCallout)
}

watch(viewer.selectedStructure, (structure) => {
  stopTracking()
  lastX = Number.NaN
  lastY = Number.NaN

  if (structure === null || !props.showCallout) return

  // The anchor is rendered by `v-if`, so it does not exist until the DOM has
  // caught up with the selection that just arrived.
  void nextTick(() => {
    if (viewer.selectedStructure.value === null) return
    if (frame === null) trackCallout()
  })
})

// The composable disposes the viewer itself. This is the loop it does not
// know about.
onBeforeUnmount(stopTracking)

const canInteract = computed(() => isAvailable.value && failure.value === null)

defineExpose({
  // state
  isAvailable,
  isLoading,
  progress,
  failure,
  selectedStructure,
  autoRotate,
  layer,
  isolatedId,
  degraded,
  canInteract,
  viewState,
  hiddenStructures,
  labelsVisible,
  section,
  canFullscreen,
  isFullscreen,
  conditionState,
  compareDividerX,

  // commands
  selectStructure: viewer.selectStructure,
  focusStructure: viewer.focusStructure,
  highlightStructure: viewer.highlightStructure,
  flashStructure: viewer.flashStructure,
  prefetchOrgan: viewer.prefetchOrgan,
  resetView: viewer.resetView,
  zoom: viewer.zoom,
  setCrossSection: viewer.setCrossSection,
  setMode: viewer.setMode,
  triggerAnimation: viewer.triggerAnimation,
  applySimulationState: viewer.applySimulationState,
  setAutoRotate,
  setLayer,
  toggleIsolate,
  setLabelsVisible: viewer.setLabelsVisible,
  setStructureVisible: viewer.setStructureVisible,
  getHiddenStructures: viewer.getHiddenStructures,
  showAllStructures,
  toggleFullscreen,
  dismissDegraded,

  // healthy vs unhealthy (handover 19 C5)
  applyCondition: viewer.applyCondition,
  clearCondition: viewer.clearCondition,
  setCompareMode: viewer.setCompareMode,
  dragCompareTo,
  nudgeCompare,

  // AI → 3D command primitives (handover 21)
  isolateStructure,
  highlightStructures: viewer.highlightStructures,
  clearHighlights: viewer.clearHighlights,
  frameStructures: viewer.frameStructures,
  orbitTo: viewer.orbitTo,
  getCameraState: viewer.getCameraState,
  setCameraState: viewer.setCameraState,
  tracePath: viewer.tracePath,
  clearTrace: viewer.clearTrace,
  listAnimations: viewer.listAnimations,
})
</script>

<template>
  <div
    ref="root"
    class="viewer-stage relative overflow-hidden rounded-card bg-[var(--color-surface)] shadow-card"
  >
    <!--
      Rule 2: the viewer owns everything inside this element. It must stay
      empty in the template — no v-if, no slot, no text node.
    -->
    <div ref="surface" class="absolute inset-0" />

    <!-- Sibling, not child. Positioned by trackCallout(), never by Vue. -->
    <div
      v-if="showCallout && selectedStructure !== null"
      ref="calloutAnchor"
      class="pointer-events-none absolute left-0 top-0 z-20 will-change-transform"
    >
      <div class="pointer-events-auto -translate-x-1/2 -translate-y-full pb-4">
        <StructureCallout
          :structure="selectedStructure"
          :accent-color="organ?.accentColor ?? 'var(--color-accent)'"
          @close="viewer.selectStructure(null)"
          @isolate="toggleIsolate(selectedStructure.id)"
        />
      </div>
    </div>

    <div
      v-if="isLoading"
      class="absolute inset-x-0 top-0 z-20 h-0.5 bg-[var(--color-hairline)]"
      role="progressbar"
      :aria-label="t('explore.stage.loading')"
      :aria-valuenow="Math.round(progress * 100)"
    >
      <div
        class="h-full bg-[var(--color-accent)] transition-[width]"
        :style="{ width: `${String(Math.round(progress * 100))}%` }"
      />
    </div>

    <!--
      Every load path has a failure path (docs/architecture.md §5.4 rule 5).
      This explains what happened; the page's structure list and metadata carry
      on working regardless, which is why nothing here is a modal.
    -->
    <div
      v-if="!canInteract"
      class="absolute inset-0 z-10 flex items-center justify-center bg-[var(--color-surface)] p-6"
      role="status"
    >
      <!--
        Opaque, not translucent. The card itself was always here; what changed
        in handover 14 is the backdrop. The viewer draws its plinth and contact
        shadow before it has anything to stand on them, so a stage with no model
        shows a large grey lens with an apology in the middle of it — and while
        the licence gate is open (docs/licence-log.md §4) that is every viewer on
        every page, which made an empty plinth the most prominent thing in the
        product. Covering it is a presentation choice and costs nothing: the
        instant a model loads, `canInteract` is true and this element is gone.
      -->
      <div class="max-w-sm rounded-card bg-[var(--color-surface-sunk)] px-5 py-4 text-center">
        <p class="font-body text-[0.9375rem] leading-relaxed text-[var(--color-ink)]">
          <template v-if="!isAvailable">
            {{ t('explore.stage.no_webgl') }}
          </template>
          <template v-else-if="failure">
            {{ failureText }}
          </template>
        </p>

        <!--
          Said once, here, rather than repeated by every page that mounts a
          stage: what still works. A failure state that only apologises leaves a
          student thinking the page is broken, when in fact everything they need
          to learn from it is beside them (PRD §31, §40).
        -->
        <p class="mt-2 font-body text-[0.9375rem] leading-relaxed text-[var(--color-ink-soft)]">
          {{ t('explore.stage.still_works') }}
        </p>
      </div>
    </div>

    <div v-else-if="organ === null" class="absolute inset-0 flex items-center justify-center p-6">
      <p class="font-body text-[0.9375rem] text-[var(--color-ink-muted)]">
        {{ t('explore.stage.no_organ') }}
      </p>
    </div>

    <!-- Lane-specific chrome: the quiz bar, a mission step, a simulation dial. -->
    <slot name="overlay" />
  </div>
</template>

<style scoped>
/*
 | The viewer mirrors its markers as a real <ul> of buttons inside its own
 | container, for hosts that do not build one. This page does build one
 | (Components/Explore/StructureIndex.vue), and it is richer — TA terms, the
 | marker colour, the same list whether or not there is a canvas. Two mirrors
 | would mean two tab stops per structure and a screen reader reading every
 | name twice, so the viewer's copy is hidden here rather than duplicated.
 |
 | `:deep` because the viewer creates these nodes itself: they carry no
 | scope attribute for the compiler to match.
 */
.viewer-stage :deep(.anatomy-viewer__structures) {
  display: none;
}

.viewer-stage :deep(.anatomy-viewer__canvas) {
  display: block;
  width: 100%;
  height: 100%;
  touch-action: none;
}

/*
 | The hover chip (handover 17). The viewer creates and positions this node
 | itself — its transform is written on a throttled pick, never bound to a
 | reactive ref — so the host's only job is to say what it looks like.
 |
 | `pointer-events: none` is load-bearing: a chip that follows the cursor and
 | accepts pointer events would sit between the cursor and the mesh it names and
 | swallow the click that selects it.
 |
 | Offset down and right of the cursor rather than centred on it, so the chip
 | never covers the structure it is pointing at, and never lands under the
 | pointer where it would fight the `cursor: pointer` affordance.
 */
.viewer-stage :deep(.anatomy-viewer__hover-chip) {
  position: absolute;
  top: 0;
  left: 0;
  z-index: 20;
  margin: 0.875rem 0 0 0.875rem;
  padding: 0.25rem 0.5rem;
  border-radius: 999px;
  background: color-mix(in srgb, var(--color-surface) 92%, transparent);
  box-shadow: var(--shadow-card, 0 1px 3px rgb(0 0 0 / 0.18));
  color: var(--color-ink);
  font-size: 0.75rem;
  line-height: 1.2;
  white-space: nowrap;
  pointer-events: none;
  will-change: transform;
}

/*
 | No easing on the chip's own movement — it is pinned to the cursor, and a
 | transition would make it lag behind by exactly the transition duration.
 | The fade in is a different question, and it is the one thing here that
 | reduced motion turns off.
 */
@media (prefers-reduced-motion: no-preference) {
  .viewer-stage :deep(.anatomy-viewer__hover-chip) {
    animation: viewer-chip-in 120ms ease-out;
  }
}

/*
 | Fullscreen: the stage fills the screen and drops the card chrome. The
 | page's aspect-ratio classes would otherwise letterbox it.
 */
.viewer-stage:fullscreen {
  width: 100%;
  height: 100%;
  aspect-ratio: auto;
  border-radius: 0;
  background: var(--color-paper);
}

/*
 | Labels mode (handover 18, C5). The viewer's defaults are wrapped in
 | `:where()`, so these win without `!important`: token-driven chips that read
 | as the same family as the hover chip and the callout.
 */
.viewer-stage :deep(.anatomy-viewer__label) {
  padding: 0.1875rem 0.5rem;
  border-radius: 999px;
  background: color-mix(in srgb, var(--color-surface) 94%, transparent);
  box-shadow: var(--shadow-card);
  color: var(--color-ink);
  font-family: var(--font-ui);
  font-size: 0.6875rem;
  font-weight: 500;
  line-height: 1.3;
  white-space: nowrap;
}

.viewer-stage :deep(.anatomy-viewer__label.is-selected) {
  background: var(--color-accent-strong);
  color: var(--color-on-accent);
}

.viewer-stage :deep(.anatomy-viewer__label-leaders line) {
  stroke: var(--color-hairline-strong);
}

@keyframes viewer-chip-in {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}
</style>
