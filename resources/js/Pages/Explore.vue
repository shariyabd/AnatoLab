<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, useTemplateRef, watch } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import CompareDivider from '@/Components/Anatomy/CompareDivider.vue'
import RelationshipGraph from '@/Components/Anatomy/RelationshipGraph.vue'
import ViewerStage from '@/Components/Anatomy/ViewerStage.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import DemonstrationOverlay from '@/Components/Demo/DemonstrationOverlay.vue'
import ShowMeMenu from '@/Components/Demo/ShowMeMenu.vue'
import AutoRotateSwitch from '@/Components/Explore/AutoRotateSwitch.vue'
import ComingSoonPanel from '@/Components/Explore/ComingSoonPanel.vue'
import ExploreToast from '@/Components/Explore/ExploreToast.vue'
import HealthPanel from '@/Components/Explore/HealthPanel.vue'
import InfoPanel from '@/Components/Explore/InfoPanel.vue'
import OrganLibrary from '@/Components/Explore/OrganLibrary.vue'
import PanelTabs from '@/Components/Explore/PanelTabs.vue'
import PointAskChips from '@/Components/Explore/PointAskChips.vue'
import StructureIndex from '@/Components/Explore/StructureIndex.vue'
import StoryPanel from '@/Components/Explore/StoryPanel.vue'
import StructurePanel from '@/Components/Explore/StructurePanel.vue'
import TipNote from '@/Components/Explore/TipNote.vue'
import ToolRail from '@/Components/Explore/ToolRail.vue'
import {
  QUIZ_FAILED_MESSAGE,
  QUIZ_FAILED_NETWORK_MESSAGE,
  addFlashcards,
  describeFlashcards,
  startOrganPractice,
} from '@/Components/Explore/exploreActions'
import Icon from '@/Components/Atelier/Icon.vue'
import TutorPanel from '@/Components/Tutor/TutorPanel.vue'
import TourEntryLink from '@/Components/Tours/TourEntryLink.vue'
import { GUIDED_TOUR_ID } from '@/composables/useAnatomyViewer'
import { useLearningEvents } from '@/composables/useLearningEvents'
import { useDemonstration } from '@/composables/useDemonstration'
import { buildView } from '@/composables/usePointAsk'
import { fetchRelationGraph, neighbourIds } from '@/composables/useRelationshipGraph'
import { usePrefersReducedMotion } from '@/composables/usePrefersReducedMotion'
import { useSound } from '@/composables/useSound'
import { useShowMe, type ShowMeOfferPayload } from '@/composables/useShowMe'
import { useStructureDetail } from '@/composables/useStructureDetail'
import { useViewerCommands, type CommandViewer } from '@/composables/useViewerCommands'
import { useI18n } from '@/i18n'
import type { OrganConditionDto, OrganStoryDto } from '@/types/body'
import type { PendingQuestion, PointAskView, TutorActionPayload } from '@/types/tutor'
import type {
  ExploreOrganCard,
  ExplorePanelTab,
  OrganDto,
  OrganPathways,
  SectionAxis,
  StructureDto,
  StructureId,
  UpcomingOrganCard,
  ViewerLayer,
} from '@/types/explore'

/**
 * Explore — PRD §6 (§5.1), handover 05, and the showcase centrepiece of
 * handover 18 (W2-EXPLORE).
 *
 * The page owns the layout and the data; `ViewerStage` owns the viewer. The
 * mounting rules that matter to F06, F07, F09 and F12 are documented on that
 * component; the page-level ones live here:
 *
 * - **Switching organs is a partial reload, not a navigation.** `router.visit`
 *   asks for the organ-scoped props alone with `preserveState`, so the Vue
 *   tree — and with it the WebGL context, the decoded model cache, and the
 *   render loop — survives. Rendering `<ViewerStage v-if="organ">` or keying
 *   it by slug would throw all three away on every click.
 * - **The structure list is not a fallback.** It is always on screen, so the
 *   keyboard path and the no-WebGL path are the same path and neither can rot
 *   (docs/architecture.md §5.4 rule 5).
 * - **Selection is page state, mirrored into the viewer — not read out of it.**
 *   With no WebGL, or a model that 404s, there are no hotspots and the viewer
 *   cannot hold a selection at all. Reading selection off the viewer would
 *   make the structure list and the panel go dead exactly when they are the
 *   only thing left (PRD §31, §40).
 * - **The model comes first on small screens.** Below lg the grid reorders:
 *   viewer, organ strip, panel tabs, structure list. The left column is
 *   `display: contents` there so its two cards can be placed independently.
 *
 * Analytics (handover 10) are fire-and-forget through `useLearningEvents`; no
 * branch here depends on one, and the viewer neither knows about them nor
 * fetches (invariant 3).
 */
const props = withDefaults(
  defineProps<{
    organs: ExploreOrganCard[]
    upcoming?: UpcomingOrganCard[]
    organ: OrganDto | null
    comingSoon?: UpcomingOrganCard | null
    /** Lesson and mission links for the organ on stage (handover 18). */
    pathways?: OrganPathways | null
    /** How the organ works, what it needs and who it talks to (handover 19, C4). */
    story?: OrganStoryDto | null
    /** Its common conditions, for the healthy-vs-unhealthy view (C4/C5). */
    conditions?: readonly OrganConditionDto[]
  }>(),
  { upcoming: () => [], comingSoon: null, pathways: null, story: null, conditions: () => [] },
)

const { t, n, locale } = useI18n()

const stage = useTemplateRef<InstanceType<typeof ViewerStage>>('stage')

const { track } = useLearningEvents()
const { play } = useSound()

const prefersReducedMotion = usePrefersReducedMotion()

const selectedId = ref<StructureId | null>(null)

const structures = computed(() => props.organ?.structures ?? [])

const selected = computed<StructureDto | null>(
  () => structures.value.find((structure) => structure.id === selectedId.value) ?? null,
)

/** Handover 22 adds the Connections tab beside handover 18's five. */
type PanelTab = ExplorePanelTab | 'connections'

const activeTab = ref<PanelTab>('overview')

const panelTabs = computed<ReadonlyArray<{ key: PanelTab; label: string; icon: string }>>(() => [
  { key: 'overview', label: t('explore.tabs.overview'), icon: 'book-open' },
  { key: 'structure', label: t('explore.tabs.structure'), icon: 'crosshair' },
  { key: 'connections', label: t('point-ask.graph.tab'), icon: 'share' },
  { key: 'story', label: t('explore.tabs.story'), icon: 'message' },
  { key: 'health', label: t('explore.tabs.health'), icon: 'heart-pulse' },
  { key: 'tutor', label: t('explore.tabs.tutor'), icon: 'sparkles' },
])

/** The other direction: a marker clicked in the canvas. */
function onViewerSelected(structure: StructureDto | null): void {
  selectedId.value = structure?.id ?? null
  pauseDemonstrationForStudent()

  if (structure !== null) {
    track('structure_selected', { contextType: 'structure', contextId: structure.id })
  }
}

/**
 * One cue per new selection, from either direction. Watched rather than
 * played in both handlers, because a list click also comes back from the
 * viewer as `structure:selected` and would otherwise chime twice. A
 * selection also brings the Structure tab forward from Overview — never away
 * from the Tutor, where the student may be mid-question about it.
 */
watch(selectedId, (id, previous) => {
  if (id === null || id === previous) return
  play('select')
  if (activeTab.value === 'overview') activeTab.value = 'structure'
})

// Switching organs invalidates the selection before the new `organ` prop's
// structures arrive, and an id from the previous organ would resolve to null
// on the next render anyway. Clearing explicitly keeps the panel from
// flickering through a stale name.
watch(
  () => props.organ?.slug,
  () => {
    selectedId.value = null
    if (activeTab.value === 'structure' || activeTab.value === 'connections') {
      activeTab.value = 'overview'
    }
  },
)

// Reported from the prop rather than from the click, so a deep link to
// /explore/heart counts as a view and a click counts exactly once. `immediate`
// covers the first render, which is the deep-link case.
watch(
  () => props.organ?.id,
  (id) => {
    if (id !== undefined) {
      track('organ_viewed', { contextType: 'organ', contextId: id })
    }
  },
  { immediate: true },
)

/** Adds `location` and the related-structure links; never gates the panel. */
const {
  detail,
  isLoading: detailLoading,
  failed: detailFailed,
} = useStructureDetail(selectedId, locale)

const selectableIds = computed(() => structures.value.map((structure) => structure.id))

const canInteract = computed(() => stage.value?.canInteract ?? false)

// ------------------------------------------------------------ organ switch

/** True while a partial reload for another organ is in flight. */
const switching = ref(false)

function openOrgan(organ: ExploreOrganCard): void {
  if (organ.slug === props.organ?.slug) return

  play('whoosh')

  // `comingSoon`, `pathways`, `story` and `conditions` travel with `organ` on
  // every switch. All of them answer "what is on the stage", and asking for one
  // without the others leaves a coming-soon banner, the last organ's lesson
  // link or its story beside the organ the student just opened.
  router.visit(`/explore/${organ.slug}`, {
    only: ['organ', 'comingSoon', 'pathways', 'story', 'conditions'],
    preserveState: true,
    preserveScroll: true,
    onStart: () => {
      switching.value = true
    },
    onFinish: () => {
      switching.value = false
    },
  })
}

/**
 * Warm the GLB while the pointer is still on the card. A miss costs nothing —
 * `prefetchOrgan` is fire-and-forget by contract.
 */
function prefetchOrgan(organ: ExploreOrganCard): void {
  if (organ.slug === props.organ?.slug) return
  stage.value?.prefetchOrgan(organ.modelUrl)
}

// -------------------------------------------------------------- selection

/**
 * Select, then ask the camera to follow. In that order: the panel and the
 * structure list must respond even when there is nothing for the camera to
 * fly to (no WebGL, or a model that never arrived).
 */
function openStructure(id: StructureId): void {
  selectedId.value = id
  pauseDemonstrationForStudent()
  void stage.value?.focusStructure(id)

  track('structure_selected', { contextType: 'structure', contextId: id })
}

/**
 * The deep link: `/explore/{organ}?structure={id}` — what a structure search
 * result opens. Read once, at setup: the page is remounted by any visit that
 * carries a query, and an organ switch drops it.
 *
 * The panel selects straight away; the camera waits for the model, because
 * before `organ:loaded` there is no marker to fly to.
 */
function structureFromUrl(): StructureId | null {
  if (typeof window === 'undefined') return null
  const id = new URLSearchParams(window.location.search).get('structure')
  if (id === null) return null
  return structures.value.some((structure) => structure.id === id) ? id : null
}

let pendingFocus: StructureId | null = structureFromUrl()

if (pendingFocus !== null) {
  selectedId.value = pendingFocus
  activeTab.value = 'structure'
}

function onStageLoaded(organ: OrganDto): void {
  const id = pendingFocus
  if (id === null || organ.id !== props.organ?.id) return
  pendingFocus = null

  // The stage's template ref is bound after its first mount completes, and
  // the first `organ:loaded` can arrive during that mount.
  void nextTick(() => {
    selectedId.value = id
    void stage.value?.focusStructure(id)
    track('structure_selected', { contextType: 'structure', contextId: id })
  })
}

// ----------------------------------------------------------------- tools

/**
 * Isolate and layer changes, reported because the viewer cannot report them.
 * Wrapped rather than tracked inside `ToolRail`: the component is a set of
 * controls and knows nothing about the organ they act on.
 */
function toggleIsolate(): void {
  stage.value?.toggleIsolate(selectedId.value)

  if (selectedId.value !== null) {
    track('structure_isolated', { contextType: 'structure', contextId: selectedId.value })
  }
}

function changeLayer(layer: ViewerLayer): void {
  stage.value?.setLayer(layer)

  track('layer_changed', { payload: { layer } })
}

function changeSection(options: { axis?: SectionAxis; offset?: number }): void {
  stage.value?.setCrossSection(true, options)
}

function toggleAutoRotate(): void {
  stage.value?.setAutoRotate(!(stage.value?.autoRotate ?? false))
}

function highlightStructure(id: StructureId | null): void {
  stage.value?.highlightStructure(id)
}

function setStructureVisible(id: StructureId, visible: boolean): void {
  stage.value?.setStructureVisible(id, visible)
}

/** A partner chip in the body story: the same partial reload as a library click. */
function openOrganBySlug(slug: string): void {
  const card = props.organs.find((candidate) => candidate.slug === slug)
  if (card !== undefined) openOrgan(card)
}

const openableSlugs = computed(() => props.organs.map((card) => card.slug))

/**
 * Named for whatever is on the stage: an organ, a taxonomy row, or neither.
 */
const pageTitle = computed(() => {
  if (props.organ !== null) return t('explore.page.title_organ', { organ: props.organ.name })
  if (props.comingSoon !== null) {
    return t('explore.page.title_coming_soon', { organ: props.comingSoon.name })
  }

  return t('explore.page.title')
})

// ------------------------------------------------------ healthy vs unhealthy

/**
 * The condition on the model — page state mirrored into the viewer, like the
 * selection. HealthPanel shows it and emits changes; this turns them into
 * viewer commands (handover 19, C5). With no usable viewer the panel still
 * lists and explains every condition; only the model controls go.
 */
const activeConditionSlug = ref<string | null>(null)
const conditionIntensity = ref(0.7)
const comparing = ref(false)

const activeCondition = computed(
  () => props.conditions.find((condition) => condition.slug === activeConditionSlug.value) ?? null,
)

function showCondition(condition: OrganConditionDto, intensity = condition.intensity): void {
  activeConditionSlug.value = condition.slug
  conditionIntensity.value = intensity
  stage.value?.applyCondition({
    preset: condition.visualPreset,
    intensity,
    target: condition.targetStructure,
  })
  if (comparing.value) stage.value?.setCompareMode({ enabled: true })
}

function setConditionIntensity(value: number): void {
  const condition = activeCondition.value
  if (condition === null) return
  showCondition(condition, value)
}

function setComparing(enabled: boolean): void {
  comparing.value = enabled
  stage.value?.setCompareMode(enabled ? { enabled: true, split: 0.5 } : { enabled: false })
}

function clearCondition(): void {
  activeConditionSlug.value = null
  if (comparing.value) setComparing(false)
  stage.value?.clearCondition()
}

// The viewer drops a condition itself when the organ changes (and says so);
// the page lets go of its copy at the same moment.
watch(
  () => props.organ?.slug,
  () => {
    activeConditionSlug.value = null
    comparing.value = false
  },
)

const compareDividerX = computed(() => stage.value?.compareDividerX ?? null)
const compareSplit = computed(() => stage.value?.conditionState?.compare.split ?? 0.5)

const dividerValueText = computed(() => {
  const condition = activeCondition.value
  if (condition === null) return ''
  const healthy = Math.round(compareSplit.value * 100)
  return `${t('health.healthy')} ${n(healthy)}% · ${condition.name} ${n(100 - healthy)}%`
})

// ------------------------------------------------------- tutor → 3D model

/**
 * The tutor's 3D actions (handover 21). The panel emits them; the command
 * runner re-validates each one against the organ on stage and drives the
 * stage through this adapter — the only way a tutor reply reaches the model.
 * Layer changes made here are the tutor's, so they are not reported as the
 * student's own `layer_changed`.
 */
const commandViewer: CommandViewer = {
  focusStructure: (id) => stage.value?.focusStructure(id) ?? Promise.resolve(),
  isolateStructure: (id) => stage.value?.isolateStructure(id),
  setLayer: (layer) => stage.value?.setLayer(layer),
  setStructureVisible: (id, visible) => stage.value?.setStructureVisible(id, visible),
  triggerAnimation: (id) => stage.value?.triggerAnimation(id) ?? Promise.resolve(),
  highlightStructures: (ids, tone) => stage.value?.highlightStructures(ids, tone),
  clearHighlights: () => stage.value?.clearHighlights(),
  orbitTo: (target) => stage.value?.orbitTo(target) ?? Promise.resolve(),
  tracePath: (ids, options) => stage.value?.tracePath(ids, options) ?? Promise.resolve(),
  clearTrace: () => stage.value?.clearTrace(),
  listAnimations: () => stage.value?.listAnimations() ?? [],
}

// --------------------------------------------- point-and-ask (handover 22)

/** The chip the student tapped, handed to the tutor panel to send. */
const pendingQuestion = ref<PendingQuestion | null>(null)

/** A chip opens the tutor with its question; a new object is a new question. */
function onPointAsk(question: PendingQuestion): void {
  pendingQuestion.value = { ...question }
  activeTab.value = 'tutor'
}

/** The 3D view, read at the moment a question is sent. */
function currentView(): PointAskView | null {
  const current = stage.value
  if (current === null || !current.canInteract) return null

  return buildView({
    viewState: current.viewState ?? null,
    isolated: (current.isolatedId ?? null) !== null,
    camera: current.getCameraState?.() ?? null,
  })
}

/**
 * `relate` (handover 21's hook, implemented here): the structure in the
 * primary tone, its graph neighbours on this organ in the secondary tone, and
 * the Connections tab open on it. The graph comes from the same memoised
 * request the panel makes.
 */
async function relateTo(id: StructureId): Promise<void> {
  selectedId.value = id
  activeTab.value = 'connections'
  stage.value?.highlightStructures([id], 'primary')

  try {
    const graph = await fetchRelationGraph(id, 2, locale.value)
    const onStage = new Set(structures.value.map((structure) => structure.id))
    const neighbours = neighbourIds(graph).filter((other) => onStage.has(other))

    if (selectedId.value === id && neighbours.length > 0) {
      stage.value?.highlightStructures(neighbours, 'secondary')
    }
  } catch {
    // The panel shows the failure; the model keeps the primary highlight.
  }
}

/** A part chosen in the Connections tree: select it and fly to it. */
function onGraphSelect(id: StructureId): void {
  openStructure(id)
  stage.value?.highlightStructures([id], 'primary')
}

function onGraphHover(id: StructureId | null): void {
  stage.value?.highlightStructures(id === null ? [] : [id], 'secondary')
}

const tutorCommands = useViewerCommands(
  () => (stage.value?.canInteract === true ? commandViewer : null),
  {
    // SEAM — handover 35 implements compare.
    onCompare: () => undefined,
    // Handover 22: highlight the structure and its graph neighbours.
    onRelate: (id) => relateTo(id),
    // Offer only: the panel shows a link to the simulation and the student
    // decides; nothing navigates from here.
    onSimulate: () => undefined,
  },
  { structureIds: () => structures.value.map((structure) => structure.id) },
)

function runTutorActions(actions: readonly TutorActionPayload[]): void {
  void tutorCommands.run(actions)
}

// ------------------------------------------- show me (handover 30)

/**
 * "Show me" demonstrations. The player runs through `tutorCommands`, the
 * same channel as the tutor's actions, so the two can never fight over the
 * camera. Scripts are built server-side from published pathways; this page
 * only fetches one and plays it.
 */
const showMe = useShowMe()

/** The organ the camera state was captured on; it is restored only onto that organ. */
let demonstrationCameraOrgan: string | null = null

const demo = useDemonstration({
  executor: tutorCommands,
  camera: () => ({
    get: () => {
      demonstrationCameraOrgan = props.organ?.slug ?? null
      return stage.value?.getCameraState?.() ?? null
    },
    set: (state) =>
      demonstrationCameraOrgan === (props.organ?.slug ?? null)
        ? (stage.value?.setCameraState?.(state) ?? Promise.resolve())
        : Promise.resolve(),
  }),
  locale: () => locale.value,
  onEnded: ({ script, stepsSeen }) => {
    if (script.pathwaySlug !== undefined) void showMe.complete(script.pathwaySlug, stepsSeen)
  },
})

async function startDemonstration(pathwaySlug: string): Promise<void> {
  const organSlug = props.organ?.slug
  if (organSlug === undefined) return

  const result = await showMe.script({ organSlug, pathwaySlug })
  if (props.organ?.slug !== organSlug) return

  if (!result.ok) {
    showToast(t(`show-me.errors.${result.error}`), 'info')
    return
  }

  demo.load(result.script)
  demo.start()
}

/** The tutor's "Watch: …" chip. A link offer is a plain link and never arrives here. */
function startFromOffer(offer: ShowMeOfferPayload): void {
  if (offer.kind === 'demonstration' && offer.pathwaySlug !== undefined) {
    void startDemonstration(offer.pathwaySlug)
  }
}

/**
 * The student picked a structure mid-demonstration: pause it. The
 * demonstration's own focus actions also select (the viewer selects as it
 * flies), but those arrive while the command runner is busy.
 */
function pauseDemonstrationForStudent(): void {
  if (demo.state.value === 'playing' && !tutorCommands.isRunning.value) demo.pause()
}

// The tutor's choreography belongs to the organ it was about; so does a demonstration.
watch(
  () => props.organ?.slug,
  () => {
    tutorCommands.cancel()
    void demo.exit()
  },
)

// ------------------------------------------------------------- narration

const storyPanel = useTemplateRef<InstanceType<typeof StoryPanel>>('storyPanel')

/** "Hear its story" on the overview: bring the story forward and start it. */
function hearStory(): void {
  activeTab.value = 'story'
  void nextTick(() => storyPanel.value?.play())
}

/**
 * The card for the organ on screen, for what the `OrganDto` does not carry:
 * its body system, thumbnail, editorial copy and atlas placement. All of it
 * already travels with the library payload.
 */
const currentCard = computed(
  () => props.organs.find((card) => card.slug === props.organ?.slug) ?? null,
)

/**
 * The honest form of the handover's "Animate": the viewer's scripted camera
 * and marker choreography. Its degraded note says so while it plays and is
 * cleared once it has finished — the note describes the tour, not the organ.
 */
async function playGuidedTour(): Promise<void> {
  await stage.value?.triggerAnimation(GUIDED_TOUR_ID)
  stage.value?.dismissDegraded('animation')
}

// ---------------------------------------------------------------- actions

const toast = ref<{ message: string; tone: 'success' | 'danger' | 'info' } | null>(null)
let toastTimer: ReturnType<typeof setTimeout> | null = null

function showToast(message: string, tone: 'success' | 'danger' | 'info'): void {
  toast.value = { message, tone }
  if (toastTimer !== null) clearTimeout(toastTimer)
  toastTimer = setTimeout(() => {
    toast.value = null
    toastTimer = null
  }, 4500)
}

function dismissToast(): void {
  toast.value = null
  if (toastTimer !== null) clearTimeout(toastTimer)
  toastTimer = null
}

onBeforeUnmount(() => {
  if (toastTimer !== null) clearTimeout(toastTimer)
})

/** Flipped off for good when an endpoint answers 404: hidden, not stubbed. */
const quizAvailable = ref(true)
const flashcardsAvailable = ref(true)
const quizBusy = ref(false)
const flashcardsBusy = ref(false)

async function startQuiz(): Promise<void> {
  const organ = props.organ
  if (organ === null || quizBusy.value) return

  quizBusy.value = true
  const result = await startOrganPractice(organ.slug)
  quizBusy.value = false

  if (result.ok) {
    router.visit(`/exams/${encodeURIComponent(result.value.id)}`)
    return
  }

  if (result.status === 404) {
    quizAvailable.value = false
    showToast(t('explore.toast.quiz_unavailable'), 'info')
    return
  }

  // Our own English fallbacks are replaced by the reader's language; a
  // message the server wrote (already localised there) is shown as it came.
  const message =
    result.message === QUIZ_FAILED_NETWORK_MESSAGE
      ? t('explore.actions.quiz_failed_network')
      : result.message === QUIZ_FAILED_MESSAGE
        ? t('explore.actions.quiz_failed')
        : result.message

  showToast(message, 'danger')
}

async function addToFlashcards(): Promise<void> {
  if (props.organ === null || flashcardsBusy.value) return

  const subject = selected.value
  const ids = subject === null ? structures.value.map((structure) => structure.id) : [subject.id]
  if (ids.length === 0) return

  flashcardsBusy.value = true
  const outcome = await addFlashcards(ids)
  flashcardsBusy.value = false

  if (outcome.unavailable && outcome.added === 0) flashcardsAvailable.value = false

  const message = describeFlashcards(outcome, subject?.name ?? null, t)

  if (outcome.added > 0) {
    play('tick')
    showToast(message, 'success')
  } else {
    showToast(message, outcome.unavailable || outcome.existing > 0 ? 'info' : 'danger')
  }
}
</script>

<template>
  <Head :title="pageTitle" />

  <!--
    One h1, and it is not visible: the organ's name is set at display size by
    the information panel, and a second copy of it above the canvas would be
    the same words twice at two sizes.
  -->
  <h1 class="sr-only">
    {{ organ ? t('explore.page.heading_organ', { organ: organ.name }) : t('explore.page.heading') }}
  </h1>

  <div
    class="explore-root grid min-w-0 grid-cols-1 items-start gap-4 lg:grid-cols-[15rem_minmax(0,1fr)_20rem] lg:gap-5 xl:grid-cols-[16.5rem_minmax(0,1fr)_23rem]"
  >
    <!--
      Navigation: the library, then what is on the model in front of you.
      `contents` below lg, so the two cards take their own places in the
      phone order (library under the viewer, structures last).
    -->
    <div
      class="contents lg:sticky lg:top-20 lg:col-start-1 lg:row-start-1 lg:block lg:max-h-[calc(100vh-6rem)] lg:space-y-4 lg:overflow-y-auto lg:pb-1"
    >
      <OrganLibrary
        class="order-2 min-w-0 lg:order-none"
        :organs="organs"
        :upcoming="upcoming"
        :current-slug="organ?.slug ?? null"
        @select="openOrgan"
        @prefetch="prefetchOrgan"
      />

      <StructureIndex
        v-if="organ"
        class="order-4 min-w-0 lg:order-none"
        :structures="structures"
        :selected-id="selectedId"
        :accent-color="organ.accentColor"
        :hidden-ids="stage?.hiddenStructures ?? []"
        :can-hide="canInteract"
        @select="openStructure"
        @hover="highlightStructure"
        @toggle-visibility="setStructureVisible"
        @show-all="stage?.showAllStructures()"
      />
    </div>

    <!--
      The stage. Everything that floats over the canvas goes in the overlay
      slot, so ViewerStage stays the shared mount F06, F07, F09 and F12 use and
      none of them inherits Explore's chrome.
    -->
    <ViewerStage
      ref="stage"
      :organ="organ"
      :reduced-motion="prefersReducedMotion"
      class="order-1 aspect-[4/5] max-h-[70svh] w-full min-w-0 sm:aspect-[4/3] sm:max-h-none lg:order-none lg:col-start-2 lg:row-start-1 lg:aspect-auto lg:h-[calc(100vh-7rem)] lg:max-h-[52rem] lg:min-h-[34rem]"
      @selected="onViewerSelected"
      @loaded="onStageLoaded"
    >
      <template #overlay>
        <ToolRail
          :disabled="!canInteract || organ === null"
          :layer="stage?.layer ?? 'solid'"
          :isolated="(stage?.isolatedId ?? null) !== null"
          :has-selection="selected !== null"
          :has-structures="structures.length > 0"
          :degraded="stage?.degraded ?? {}"
          :auto-rotate="stage?.autoRotate ?? false"
          :reduced-motion="prefersReducedMotion"
          :labels="stage?.labelsVisible ?? false"
          :section="stage?.section"
          :can-fullscreen="stage?.canFullscreen ?? false"
          :fullscreen="stage?.isFullscreen ?? false"
          @update:layer="changeLayer"
          @update:labels="(value: boolean) => stage?.setLabelsVisible(value)"
          @section="changeSection"
          @zoom="(direction: 1 | -1) => stage?.zoom(direction)"
          @reset="stage?.resetView()"
          @toggle-isolate="toggleIsolate"
          @toggle-auto-rotate="toggleAutoRotate"
          @toggle-fullscreen="stage?.toggleFullscreen()"
          @dismiss-note="
            (capability: string) =>
              stage?.dismissDegraded(
                capability as 'isolate' | 'layers' | 'animation' | 'crossSection' | 'condition',
              )
          "
        />

        <!-- Show me (handover 30): the organ's demonstrable pathways, and the player. -->
        <ShowMeMenu
          v-if="canInteract && organ"
          :organ-slug="organ.slug"
          :structure-id="demo.active.value ? null : selectedId"
          :disabled="!canInteract"
          @choose="startDemonstration"
        />
        <DemonstrationOverlay
          v-if="demo.active.value && demo.script.value"
          :title="demo.script.value.title"
          :step="demo.step.value"
          :index="demo.index.value"
          :total="demo.total.value"
          :state="demo.state.value"
          :narration="demo.narration.value"
          @play="demo.play"
          @pause="demo.pause"
          @next="demo.next"
          @previous="demo.previous"
          @exit="demo.exit"
          @continue="demo.continue"
          @toggle-narration="demo.toggleNarration"
        />

        <!--
          Healthy | condition: the handle over the viewer's own split (C5). The
          viewer draws both halves; this is only what the student drags.
        -->
        <CompareDivider
          v-if="canInteract && activeCondition && comparing && compareDividerX !== null"
          :x="compareDividerX"
          :split="compareSplit"
          :healthy-label="t('health.healthy')"
          :condition-label="activeCondition.name"
          :handle-label="t('health.divider_label', { condition: activeCondition.name })"
          :value-text="dividerValueText"
          @drag="(clientX: number) => stage?.dragCompareTo(clientX)"
          @nudge="(delta: number) => stage?.nudgeCompare(delta)"
        />

        <!--
          What is on the model while a condition shows, and the way back to
          healthy — labelled illustrative on the stage itself (D4), not only in
          the Health tab the student may since have left.
        -->
        <div
          v-if="canInteract && activeCondition"
          class="absolute inset-x-0 z-[26] mx-auto flex w-fit max-w-[calc(100%-1rem)] items-center gap-2 rounded-full bg-[var(--color-surface)]/95 py-1 pr-1 pl-3 text-xs shadow-card max-md:bottom-[4.5rem] md:bottom-3"
          data-condition-chip
        >
          <Icon name="info" class="size-3.5 shrink-0 text-[var(--color-warning-ink)]" />
          <span class="min-w-0 text-[var(--color-ink-soft)]">
            {{ t('health.illustrative_title') }} ·
            <span class="font-semibold text-[var(--color-ink)]">{{ activeCondition.name }}</span>
          </span>
          <button
            type="button"
            class="shrink-0 cursor-pointer rounded-full p-1 text-[var(--color-ink-muted)] transition-colors hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)]"
            :aria-label="t('health.show_healthy')"
            @click="clearCondition"
          >
            <Icon name="close" class="size-3" />
          </button>
        </div>

        <template v-if="canInteract">
          <TipNote />

          <!--
            On a scrim, not bare on the canvas: warm grey on a mid-grey model
            is 2.2:1, and a caption only legible against a pale specimen is not
            a caption.
          -->
          <SectionLabel
            v-if="!activeCondition"
            class="absolute bottom-3 left-3 z-10 rounded-full bg-[var(--color-surface)]/85 px-2.5 py-1 max-md:hidden"
          >
            {{ t('explore.page.specimen')
            }}<template v-if="organ"> &middot; {{ organ.name }}</template>
          </SectionLabel>

          <!--
            Rotate lives on the rail. The switch stays only where the rail's
            Rotate is removed — under reduced motion — to say why it is gone
            rather than leave a silent gap.
          -->
          <AutoRotateSwitch
            v-if="prefersReducedMotion"
            class="max-md:hidden"
            :model-value="stage?.autoRotate ?? false"
            :reduced-motion="prefersReducedMotion"
            @update:model-value="(value: boolean) => stage?.setAutoRotate(value)"
          />
        </template>
      </template>
    </ViewerStage>

    <!-- Detail: the organ, the selected structure, and the tutor. -->
    <div
      class="order-3 min-w-0 lg:sticky lg:top-20 lg:order-none lg:col-start-3 lg:row-start-1 lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto lg:pb-1"
    >
      <!--
        A slug that is in the taxonomy with no model yet. It replaces the
        panel rather than sitting above it: with `organ` null there is nothing
        to describe, and two empty states stacked is not more honest than one
        that says what is going on (handover 16).
      -->
      <ComingSoonPanel v-if="comingSoon" :organ="comingSoon" />

      <PanelTabs
        v-else
        v-model="activeTab"
        :tabs="panelTabs"
        :lazy="['tutor', 'connections']"
        :label="t('explore.page.panel_label')"
      >
        <template #overview>
          <InfoPanel
            :organ="organ"
            :loading="switching"
            :body-system-name="currentCard?.bodySystem?.name ?? null"
            :thumbnail-url="currentCard?.thumbnailUrl ?? null"
            :editorial="currentCard?.editorial ?? null"
            :pathways="pathways"
            :in-atlas="currentCard?.inAtlas ?? false"
            :quiz-available="quizAvailable"
            :flashcards-available="flashcardsAvailable"
            :quiz-busy="quizBusy"
            :flashcards-busy="flashcardsBusy"
            :flashcards-target="selected?.name ?? null"
            :has-story="story !== null && story.narration.trim() !== ''"
            @play-tour="playGuidedTour"
            @quiz="startQuiz"
            @flashcards="addToFlashcards"
            @hear-story="hearStory"
          />
          <TourEntryLink :organ-slug="organ?.slug ?? null" />
        </template>

        <template #structure>
          <StructurePanel
            :structure="selected"
            :detail="detail"
            :detail-loading="detailLoading"
            :detail-failed="detailFailed"
            :selectable-ids="selectableIds"
            :organ-slug="organ?.slug ?? null"
            @select-related="openStructure"
          />
          <PointAskChips
            v-if="selected"
            class="mt-4"
            :structure-id="selected.id"
            :structure-name="selected.name"
            :organ-slug="organ?.slug ?? null"
            @ask="onPointAsk"
          />
        </template>

        <template #connections>
          <RelationshipGraph
            :structure-id="selectedId"
            :structure-name="selected?.name ?? null"
            :selectable-ids="selectableIds"
            @select="onGraphSelect"
            @hover="onGraphHover"
          />
        </template>

        <template #story>
          <StoryPanel
            v-if="organ"
            ref="storyPanel"
            :organ-name="organ.name"
            :organ-slug="organ.slug"
            :story="story"
            :openable="openableSlugs"
            @open-organ="openOrganBySlug"
          />
        </template>

        <template #health>
          <HealthPanel
            v-if="organ"
            :organ-name="organ.name"
            :conditions="conditions"
            :active-slug="activeConditionSlug"
            :intensity="conditionIntensity"
            :compare="comparing"
            :viewer-available="canInteract"
            @select="(condition: OrganConditionDto) => showCondition(condition)"
            @clear="clearCondition"
            @intensity="setConditionIntensity"
            @compare="setComparing"
          />
        </template>

        <!--
          AI tutor panel — the seat handover 05 left, handover 08 built and
          handover 14 wired. Mounted on first visit and kept alive after, so a
          conversation survives a look at the Overview.

          Note the `Number()`: `StructureId` is an opaque string on this side
          of the contract (docs/architecture.md §5.4 rule 4) and the panel's
          prop is typed as an int. Converting at the boundary is correct;
          widening StructureId is not.
        -->
        <template #tutor>
          <div id="explore-tutor-slot" data-slot="ai-tutor" class="min-h-[26rem]">
            <TutorPanel
              :organ-slug="organ?.slug ?? null"
              :organ-name="organ?.name ?? null"
              :structure-id="selectedId === null ? null : Number(selectedId)"
              :structure-name="selected?.name ?? null"
              :viewer-actions="canInteract"
              :pending-question="pendingQuestion"
              :view-context="currentView"
              :show-me-offers="canInteract"
              @actions="runTutorActions"
              @show-me="startFromOffer"
            />
          </div>
        </template>
      </PanelTabs>
    </div>
  </div>

  <ExploreToast
    :message="toast?.message ?? null"
    :tone="toast?.tone ?? 'info'"
    @dismiss="dismissToast"
  />
</template>

<style>
/*
 | Bangla has no capitals, so the tracked small-caps label step (0.6875rem,
 | uppercase) renders Bangla section labels smaller than the body text beside
 | them. Under `lang="bn"` the labels on this page step up to a readable size;
 | theme.css already removes their letter-spacing.
 */
.explore-root :where(.text-label):lang(bn) {
  font-size: 0.8125rem;
  font-weight: 600;
}
</style>
