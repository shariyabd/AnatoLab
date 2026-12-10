<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, shallowRef, useTemplateRef, watch } from 'vue'
import { Head } from '@inertiajs/vue3'
import ViewerStage from '@/Components/Anatomy/ViewerStage.vue'
import DemonstrationOverlay from '@/Components/Demo/DemonstrationOverlay.vue'
import {
  stageCommandViewer,
  stageDemonstrationCamera,
  type CommandStage,
} from '@/Components/Demo/stageCommandViewer'
import TourAssessment from '@/Components/Tours/TourAssessment.vue'
import TourHealthStop from '@/Components/Tours/TourHealthStop.vue'
import TourResumeBanner from '@/Components/Tours/TourResumeBanner.vue'
import TourStopRail from '@/Components/Tours/TourStopRail.vue'
import TutorPanel from '@/Components/Tutor/TutorPanel.vue'
import { UiButton } from '@/Components/Ui'
import { useDemonstration } from '@/composables/useDemonstration'
import { usePrefersReducedMotion } from '@/composables/usePrefersReducedMotion'
import { estimateMinutes, useTour } from '@/composables/useTour'
import { useViewerCommands } from '@/composables/useViewerCommands'
import { useI18n } from '@/i18n'
import { trapFocus } from '@/lib/focusTrap'
import type { OrganDto } from '@/anatomy/types'
import type { ExamSession } from '@/types/exams'
import type { TutorActionPayload } from '@/types/tutor'
import type { TourDto, TourProgressDto, TourProgressEvent, TourStopDto } from '@/types/tours'

/**
 * One guided tour (handover 31): the viewer, the stop rail, and whatever the
 * current stop shows — a demonstration, approved health statements, or the
 * closing check.
 *
 * Choreography is handover 30's: each scripted stop is a DemonstrationScript
 * played by `useDemonstration` through this page's command channel, the same
 * channel the tutor's actions use. The page never moves on by itself between
 * stops: when one ends the rail offers the next and the student presses
 * Continue. "Ask the tutor" pauses the stop and opens a drawer; "Back to the
 * tour" re-applies the current step and plays on from the same stop.
 *
 * Display only: fetches live in `useTour`, and correctness lives on the
 * server (the check's verdicts come from the assessments API).
 */
const props = defineProps<{
  tour: TourDto
  organ: OrganDto
}>()

const { t, locale } = useI18n()
const tours = useTour()
const reducedMotion = usePrefersReducedMotion()

const stage = useTemplateRef<InstanceType<typeof ViewerStage>>('stage')
const stageAdapter = (): CommandStage | null =>
  (stage.value as unknown as CommandStage | null) ?? null
const commandViewer = stageCommandViewer(stageAdapter)
const commands = useViewerCommands(
  () => (stage.value?.canInteract === true ? commandViewer : null),
  {},
  { structureIds: () => props.organ.structures.map((structure) => structure.id) },
)

// ------------------------------------------------------------------ state

/** Stops the student will see; an unavailable stop is skipped, never filled in. */
const stops = computed(() => props.tour.stops.filter((stop) => stop.available))
const progress = ref<TourProgressDto>(props.tour.progress)
const completed = ref<string[]>([...props.tour.progress.completedStopKeys])

type Phase = 'ready' | 'stop' | 'finished'
const phase = ref<Phase>(props.tour.progress.status === 'completed' ? 'finished' : 'ready')
const currentKey = ref<string | null>(null)
/** The current scripted stop has ended; the rail offers the next one. */
const awaitingContinue = ref(false)
const errorKey = ref<string | null>(null)

const currentStop = computed<TourStopDto | null>(
  () => stops.value.find((stop) => stop.key === currentKey.value) ?? null,
)
const nextStop = computed<TourStopDto | null>(() => {
  const index = stops.value.findIndex((stop) => stop.key === currentKey.value)
  return index < 0 ? null : (stops.value[index + 1] ?? null)
})
const savedStop = computed<TourStopDto | null>(() =>
  progress.value.status === 'in_progress'
    ? (stops.value.find((stop) => stop.key === progress.value.currentStopKey) ?? null)
    : null,
)
const minutes = computed(() => estimateMinutes(props.tour.estimatedSeconds))
const currentNumber = computed(() =>
  currentStop.value === null ? 0 : stops.value.indexOf(currentStop.value) + 1,
)

// ---------------------------------------------------------- demonstration

const demo = useDemonstration({
  executor: commands,
  camera: () => stageDemonstrationCamera(stageAdapter),
  locale: () => locale.value,
  onEnded: () => void onScriptEnded(),
})

async function record(change: TourProgressEvent): Promise<void> {
  if (change.event === 'completed' && !completed.value.includes(change.stopKey)) {
    completed.value = [...completed.value, change.stopKey]
  }
  const saved = await tours.progress(props.tour.slug, change)
  if (saved !== null) {
    progress.value = saved
    completed.value = [...new Set([...completed.value, ...saved.completedStopKeys])]
  }
}

async function onScriptEnded(): Promise<void> {
  const key = currentKey.value
  if (key === null) return
  await record({ event: 'completed', stopKey: key })
  awaitingContinue.value = true
}

// ------------------------------------------------------------------ stops

const assessmentSession = shallowRef<ExamSession | null>(null)
const assessmentState = ref<'idle' | 'loading' | 'ready' | 'unavailable'>('idle')

async function goToStop(key: string): Promise<void> {
  const stop = stops.value.find((candidate) => candidate.key === key)
  if (stop === undefined) return

  closeDrawer(false)
  errorKey.value = null
  awaitingContinue.value = false
  currentKey.value = key
  phase.value = 'stop'
  void record({ event: 'reached', stopKey: key })

  if (stop.script !== null) {
    demo.load(stop.script)
    demo.start()
    return
  }

  if (demo.active.value) await demo.exit()

  if (stop.kind === 'assessment') await loadAssessment()
}

async function loadAssessment(): Promise<void> {
  assessmentState.value = 'loading'
  const result = await tours.assessment(props.tour.slug)

  if (!result.ok) {
    assessmentState.value = 'idle'
    errorKey.value = 'tours.errors.load_failed'
    return
  }

  assessmentSession.value = result.session
  assessmentState.value = result.session === null ? 'unavailable' : 'ready'
}

function begin(): void {
  void (async () => {
    await record({ event: 'start' })
    const first = stops.value[0]
    if (first !== undefined) await goToStop(first.key)
  })()
}

function resume(): void {
  const key = savedStop.value?.key
  if (key !== undefined) void goToStop(key)
}

function continueTour(): void {
  const next = nextStop.value
  if (next !== null) {
    void goToStop(next.key)
    return
  }
  void finish()
}

async function completeCurrent(): Promise<void> {
  const key = currentKey.value
  if (key !== null) await record({ event: 'completed', stopKey: key })
  continueTour()
}

async function onAssessmentSubmitted(): Promise<void> {
  const key = currentKey.value
  if (key !== null) await record({ event: 'completed', stopKey: key })
  await finish()
}

async function finish(): Promise<void> {
  const result = await tours.complete(props.tour.slug)

  if (!result.ok) {
    errorKey.value =
      result.error === 'not_finished' ? 'tours.errors.not_finished' : 'tours.errors.load_failed'
    return
  }

  progress.value = result.progress
  if (demo.active.value) await demo.exit()
  awaitingContinue.value = false
  phase.value = 'finished'
}

/** The script ended on the last stop and there is no check: finishing is the next step. */
const canFinishHere = computed(
  () => phase.value === 'stop' && awaitingContinue.value && nextStop.value === null,
)

// ------------------------------------------------------ the tutor drawer

const drawerOpen = ref(false)
const drawer = useTemplateRef<HTMLElement>('drawer')
let releaseTrap: (() => void) | null = null

/** The structure the current step focuses (or first highlights), for the tutor's context. */
const focusedStructureId = computed<number | null>(() => {
  const actions = demo.step.value?.actions ?? []
  const focus = actions.find((action) => action.type === 'focus')
  const highlight = actions.find((action) => action.type === 'highlight')
  const id =
    focus?.type === 'focus'
      ? focus.structureId
      : highlight?.type === 'highlight'
        ? highlight.structureIds[0]
        : undefined
  // StructureId is opaque on this side; the panel takes the server's integer id.
  const numeric = id === undefined ? Number.NaN : Number(id)
  return Number.isInteger(numeric) ? numeric : null
})

function askTutor(): void {
  demo.pause()
  drawerOpen.value = true
}

function closeDrawer(resumeTour: boolean): void {
  if (!drawerOpen.value) return
  drawerOpen.value = false

  if (resumeTour && demo.script.value !== null) {
    // Re-apply the step the student was on, then play on from this stop.
    demo.goTo(demo.index.value)
    demo.play()
  }
}

function runTutorActions(actions: readonly TutorActionPayload[]): void {
  void commands.run(actions)
}

watch(drawerOpen, async (open) => {
  releaseTrap?.()
  releaseTrap = null
  if (!open) return
  await nextTick()
  if (drawer.value !== null) {
    releaseTrap = trapFocus(drawer.value, { onEscape: () => closeDrawer(true) })
  }
})

onBeforeUnmount(() => releaseTrap?.())
</script>

<template>
  <Head :title="tour.title" />

  <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]" data-tour-page>
    <ViewerStage
      ref="stage"
      :organ="organ"
      :reduced-motion="reducedMotion"
      class="aspect-[4/5] max-h-[70svh] w-full min-w-0 sm:aspect-[4/3] lg:aspect-auto lg:h-[calc(100vh-8rem)] lg:max-h-[52rem] lg:min-h-[32rem]"
    >
      <template #overlay>
        <DemonstrationOverlay
          v-if="phase === 'stop' && demo.active.value && demo.script.value"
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
        >
          <template #controls-extra>
            <UiButton
              variant="secondary"
              size="sm"
              icon="message"
              data-tour-ask-tutor
              @click="askTutor"
            >
              {{ t('tours.show.ask_tutor') }}
            </UiButton>
          </template>
        </DemonstrationOverlay>
      </template>
    </ViewerStage>

    <aside class="min-w-0 space-y-5">
      <header>
        <p class="text-[0.75rem] font-medium text-[var(--color-ink-soft)]">
          <a href="/tours" class="underline-offset-2 hover:underline">{{
            t('tours.show.all_tours')
          }}</a>
        </p>
        <h1 class="mt-1 font-display text-[1.5rem] leading-tight font-semibold">
          {{ tour.title }}
        </h1>
        <p class="mt-1 text-[0.875rem] text-[var(--color-ink-soft)]" data-tour-estimate>
          {{ t('tours.show.estimate', { count: minutes }) }}
          <template v-if="currentStop">
            ·
            {{ t('tours.show.stop_of', { n: currentNumber, total: stops.length }) }}
          </template>
        </p>
      </header>

      <template v-if="phase === 'ready'">
        <TourResumeBanner
          v-if="savedStop"
          :stop-title="savedStop.title"
          @resume="resume"
          @start-over="begin"
        />
        <UiButton v-else icon="play" data-tour-start @click="begin">
          {{ t('tours.show.start') }}
        </UiButton>
      </template>

      <section
        v-if="phase === 'finished'"
        role="status"
        class="rounded-card border border-[var(--color-hairline)] p-4"
        data-tour-finished
      >
        <h2 class="font-display text-[1.25rem] font-semibold">{{ t('tours.show.finished') }}</h2>
        <p class="mt-1 text-[0.875rem] text-[var(--color-ink-soft)]">
          {{ t('tours.show.finished_body', { title: tour.title }) }}
        </p>
        <div class="mt-3 flex flex-wrap gap-2">
          <UiButton variant="secondary" data-tour-start-over @click="begin">
            {{ t('tours.show.start_over') }}
          </UiButton>
        </div>
      </section>

      <TourStopRail
        :stops="stops"
        :current-key="currentKey"
        :completed-keys="completed"
        :awaiting-continue="phase === 'stop' && awaitingContinue"
        :reduced-motion="reducedMotion"
        @select="(key: string) => void goToStop(key)"
        @continue="continueTour"
      />

      <UiButton v-if="canFinishHere" icon-right="flag" data-tour-finish @click="finish">
        {{ t('tours.show.continue') }}
      </UiButton>

      <template v-if="phase === 'stop' && currentStop">
        <TourHealthStop
          v-if="currentStop.kind === 'health' && currentStop.statements"
          :title="currentStop.title"
          :statements="currentStop.statements"
          @continue="completeCurrent"
        />

        <template v-else-if="currentStop.kind === 'assessment'">
          <TourAssessment
            v-if="assessmentState === 'ready' && assessmentSession"
            :key="assessmentSession.id"
            :session="assessmentSession"
            @submitted="onAssessmentSubmitted"
          />
          <div v-else-if="assessmentState === 'unavailable'" class="space-y-3">
            <p class="text-[0.875rem] text-[var(--color-ink-soft)]">
              {{ t('tours.assessment.unavailable') }}
            </p>
            <UiButton icon-right="flag" data-tour-finish @click="finish">
              {{ t('tours.show.continue') }}
            </UiButton>
          </div>
        </template>

        <UiButton
          v-else-if="currentStop.script && !demo.active.value"
          variant="secondary"
          icon="repeat"
          data-tour-replay
          @click="goToStop(currentStop.key)"
        >
          {{ t('tours.show.replay') }}
        </UiButton>
      </template>

      <p
        v-if="errorKey"
        role="alert"
        class="text-[0.875rem] text-[var(--color-danger-ink)]"
        data-tour-error
      >
        {{ t(errorKey) }}
      </p>
    </aside>
  </div>

  <div
    v-if="drawerOpen"
    ref="drawer"
    role="dialog"
    aria-modal="true"
    :aria-label="t('tours.show.tutor_label')"
    class="fixed inset-y-0 right-0 z-[70] flex w-full max-w-md flex-col gap-3 overflow-y-auto border-l border-[var(--color-hairline)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-overlay)]"
    :class="reducedMotion ? '' : 'tour-drawer-motion'"
    data-tour-drawer
  >
    <UiButton variant="secondary" icon="arrow-left" data-tour-back @click="closeDrawer(true)">
      {{ t('tours.show.back_to_tour') }}
    </UiButton>
    <TutorPanel
      :organ-slug="organ.slug"
      :organ-name="organ.name"
      :structure-id="focusedStructureId"
      :viewer-actions="true"
      @actions="runTutorActions"
    />
  </div>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
  .tour-drawer-motion {
    animation: tour-drawer-in var(--duration-base) var(--ease-atelier) both;
  }
}

@keyframes tour-drawer-in {
  from {
    transform: translateX(100%);
  }
  to {
    transform: none;
  }
}
</style>
