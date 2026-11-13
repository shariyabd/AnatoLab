<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import ViewerStage from '@/Components/Anatomy/ViewerStage.vue'
import ExamFocusLayout from '@/Components/Exam/ExamFocusLayout.vue'
import ExamQuestionCard from '@/Components/Exam/ExamQuestionCard.vue'
import ExamTimer from '@/Components/Exam/ExamTimer.vue'
import PracticeFeedbackCard from '@/Components/Exam/PracticeFeedbackCard.vue'
import ProctoringCheck from '@/Components/Exam/ProctoringCheck.vue'
import ProctoringStatus from '@/Components/Exam/ProctoringStatus.vue'
import QuestionNavigator from '@/Components/Exam/QuestionNavigator.vue'
import SubmitDialog from '@/Components/Exam/SubmitDialog.vue'
import { UiBadge, UiButton, UiCard, UiEmptyState, UiSkeleton } from '@/Components/Ui'
import { useExamSession } from '@/composables/useExamSession'
import { useExamTimer } from '@/composables/useExamTimer'
import { usePrefersReducedMotion } from '@/composables/usePrefersReducedMotion'
import { useProctoring } from '@/composables/useProctoring'
import { useSound } from '@/composables/useSound'
import { examErrorText } from '@/composables/useExamApi'
import { useI18n } from '@/i18n'
import type { ExamSession, OrganDto, StructureDto } from '@/types/exams'

/**
 * Taking an assessment session — handover 18, contract C2.
 *
 * A focused layout (no app chrome): header with title, timer and progress; the
 * question; a navigator grid of every question. Spatial questions put the 3D
 * viewer in quiz mode above the question and a visible structure list inside
 * it, so the answer is reachable without WebGL.
 *
 * Correctness never lives here. Exam mode reveals nothing until submit;
 * practice mode shows what the server returned for each committed answer, and
 * moves on only when the student presses Continue.
 */
defineOptions({ layout: ExamFocusLayout })

const props = defineProps<{ session: ExamSession }>()

const exam = useExamSession(props.session)
const { t, n } = useI18n()

const errorText = computed(() => examErrorText(exam.error.value, t))
const passMarkText = computed(() => n(props.session.passMark / 100, { style: 'percent' }))
const { play } = useSound()
const reducedMotion = usePrefersReducedMotion()

const inProgress = props.session.status === 'in_progress'
const proctored = inProgress && props.session.mode === 'exam' && props.session.proctored

const submitOpen = ref(false)
const navigatorOpen = ref(false)
const leaving = ref(false)

// ------------------------------------------------------------------ timer

/** A proctored exam's server clock waits for Begin; the countdown waits with it. */
const awaitingStart = inProgress && props.session.awaitingStart === true

const timer = useExamTimer(inProgress ? props.session.remainingSeconds : null, {
  onWarn: () => play('tick'),
  onTick: () => play('tick'),
  onExpire: () => void finish(true),
  autoStart: !awaitingStart,
})

// ------------------------------------------------------------ proctoring

const proctoring = useProctoring({
  report: (type, detail) => exam.reportIntegrity(type, detail),
  onEvent: () => play('wrong'),
})
const checkOpen = ref(proctored)
const beginning = ref(false)

async function beginProctored(): Promise<void> {
  if (beginning.value) return
  beginning.value = true

  // Start the server clock first, then count down from what it says. If the
  // request fails the local clock still runs from the full limit; the server
  // starts its own on the first answer, so the student is never short-changed.
  const remaining = await exam.begin()
  if (remaining !== null) timer.sync(remaining)

  beginning.value = false
  checkOpen.value = false
  proctoring.start()
  timer.start()
}

function leave(): void {
  proctoring.stop()
  router.visit('/exams')
}

// ---------------------------------------------------------------- viewer

const stage = useTemplateRef<InstanceType<typeof ViewerStage>>('stage')
const hasSpatial = props.session.questions.some((question) => question.type === 'spatial')
const isSpatial = computed(() => exam.current.value?.type === 'spatial')

const organFor = (slug: string | undefined): OrganDto | null =>
  slug === undefined ? null : (props.session.organs[slug] ?? null)

const currentOrgan = computed(() => organFor(exam.current.value?.organSlug))

/** The organ the viewer shows: the current spatial one, else the last one it had. */
const viewerOrgan = ref<OrganDto | null>(
  organFor(props.session.questions.find((q) => q.type === 'spatial')?.organSlug),
)
watch(currentOrgan, (organ) => {
  if (isSpatial.value && organ !== null) viewerOrgan.value = organ
})

const structures = computed<readonly StructureDto[]>(() => currentOrgan.value?.structures ?? [])

const correctStructureName = computed(() => {
  const id = exam.currentFeedback.value?.correctStructureId
  if (id === undefined || id === null) return null

  return structures.value.find((structure) => structure.id === id)?.name ?? null
})

/** Re-mark the student's own pick when returning to an answered spatial question. */
watch(
  () => exam.current.value?.id,
  async () => {
    await nextTick()
    const question = exam.current.value
    if (question === null || question.type !== 'spatial') return
    stage.value?.highlightStructure(exam.choices[question.id]?.structureId ?? null)
  },
)

function onPicked(structure: StructureDto): void {
  if (!isSpatial.value) return
  void chooseStructure(structure.id)
}

// ------------------------------------------------------------- answering

async function afterAnswer(structureId: string | null): Promise<void> {
  const feedback = exam.currentFeedback.value
  if (!exam.isPractice || feedback === null) return

  play(feedback.wasCorrect ? 'correct' : 'wrong')

  if (structureId !== null) stage.value?.flashStructure(structureId, feedback.wasCorrect)
  const correct = feedback.correctStructureId ?? null
  if (!feedback.wasCorrect && correct !== null && correct !== structureId) {
    stage.value?.flashStructure(correct, true)
  }
}

async function chooseOption(optionId: string): Promise<void> {
  if (exam.locked.value || exam.saving.value) return
  if (!exam.isPractice) play('select')
  await exam.answer({ optionId })
  await afterAnswer(null)
}

async function chooseStructure(structureId: string): Promise<void> {
  if (exam.locked.value || exam.saving.value) return
  if (!exam.isPractice) play('select')
  stage.value?.highlightStructure(structureId)
  await exam.answer({ structureId })
  await afterAnswer(structureId)
}

async function submitText(text: string): Promise<void> {
  if (exam.locked.value || exam.saving.value) return
  await exam.answer({ text })
  await afterAnswer(null)
}

function onContinue(): void {
  if (exam.isLast.value) {
    submitOpen.value = true

    return
  }
  exam.next()
}

function toggleFlag(): void {
  const question = exam.current.value
  if (question === null) return
  play(exam.flagged[question.id] ? 'hover' : 'select')
  void exam.toggleFlag()
}

// ---------------------------------------------------------------- submit

async function finish(expired = false): Promise<void> {
  if (leaving.value) return

  const result = await exam.submit()

  // On expiry the server has the final word either way — go to the result.
  if (result === null && !expired) return

  leaving.value = true
  submitOpen.value = false
  timer.stop()
  proctoring.stop()
  void proctoring.exitFullscreen()
  window.removeEventListener('beforeunload', onBeforeUnload)
  router.visit(`/exams/${props.session.id}/result`)
}

// -------------------------------------------------------------- keyboard

function isTyping(target: EventTarget | null): boolean {
  if (!(target instanceof HTMLElement)) return false

  return (
    target.isContentEditable ||
    ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName) ||
    target.closest('[role="dialog"]') !== null
  )
}

function onKeydown(event: KeyboardEvent): void {
  if (!inProgress || leaving.value || submitOpen.value || checkOpen.value) return
  if (event.metaKey || event.ctrlKey || event.altKey || isTyping(event.target)) return

  const question = exam.current.value
  if (question === null) return

  if (event.key === 'ArrowRight') {
    event.preventDefault()
    exam.next()
  } else if (event.key === 'ArrowLeft') {
    event.preventDefault()
    exam.prev()
  } else if (event.key === 'f' || event.key === 'F') {
    event.preventDefault()
    toggleFlag()
  } else if (/^[1-9]$/.test(event.key) && question.type === 'mcq') {
    const option = question.options[Number(event.key) - 1]
    if (option !== undefined) {
      event.preventDefault()
      void chooseOption(option.id)
    }
  }
}

function onBeforeUnload(event: BeforeUnloadEvent): void {
  if (leaving.value || exam.isPractice) return
  event.preventDefault()
}

onMounted(() => {
  window.addEventListener('keydown', onKeydown)
  if (inProgress) window.addEventListener('beforeunload', onBeforeUnload)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
  window.removeEventListener('beforeunload', onBeforeUnload)
  proctoring.stop()
})

const progressPercent = computed(() =>
  exam.total === 0 ? 0 : Math.round((exam.answeredCount.value / exam.total) * 100),
)
</script>

<template>
  <Head :title="session.title" />

  <!-- Header -->
  <header
    class="sticky top-0 z-40 border-b border-[var(--color-hairline)] bg-[color-mix(in_srgb,var(--color-paper)_88%,transparent)] backdrop-blur-md"
  >
    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 sm:px-5">
      <!-- min-w keeps the title readable: on a phone the controls wrap below it. -->
      <div class="flex min-w-[13rem] flex-1 items-center gap-3">
        <span
          class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]"
          aria-hidden="true"
        >
          <Icon :name="session.mode === 'exam' ? 'graduation-cap' : 'target'" class="size-4.5" />
        </span>
        <div class="min-w-0">
          <h1 class="atelier-display truncate text-[1.125rem] font-semibold sm:text-[1.25rem]">
            {{ session.title }}
          </h1>
          <p class="text-[0.75rem] text-[var(--color-ink-soft)]">
            {{ t(`exams.mode.${session.mode}`) }} ·
            {{ t('exams.take.pass_mark', { percent: passMarkText }) }}
          </p>
        </div>
      </div>

      <div class="ml-auto flex items-center gap-2 sm:gap-3">
        <ProctoringStatus v-if="proctored && proctoring.active.value" :proctoring="proctoring" />
        <ExamTimer
          v-if="timer.timed && timer.formatted.value !== null && timer.remaining.value !== null"
          :formatted="timer.formatted.value"
          :level="timer.level.value"
          :remaining="timer.remaining.value"
        />
        <UiButton
          v-if="inProgress && exam.total > 0"
          size="sm"
          icon="send"
          :disabled="exam.submitting.value"
          @click="submitOpen = true"
        >
          {{ exam.isPractice ? t('exams.take.finish') : t('exams.take.submit') }}
        </UiButton>
      </div>

      <div
        v-if="inProgress && exam.total > 0"
        class="flex w-full items-center gap-3"
        aria-hidden="true"
      >
        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-[var(--color-surface-sunk)]">
          <div
            class="h-full rounded-full bg-[var(--color-accent-strong)] transition-[width] duration-[var(--duration-slow)] ease-[var(--ease-atelier)]"
            :style="{ width: `${progressPercent}%` }"
          />
        </div>
        <span class="text-[0.75rem] tabular-nums text-[var(--color-ink-soft)]">
          {{ t('exams.take.answered', { answered: exam.answeredCount.value, total: exam.total }) }}
        </span>
      </div>
    </div>
  </header>

  <div class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-5 lg:py-8">
    <!-- Ended -->
    <UiCard v-if="!inProgress" class="mx-auto max-w-lg">
      <UiEmptyState
        icon="check-circle"
        :title="
          session.status === 'expired'
            ? t('exams.take.ended_expired')
            : t('exams.take.ended_complete')
        "
        :description="t('exams.take.ended_body')"
      >
        <template #actions>
          <UiButton :href="`/exams/${session.id}/result`" icon-right="arrow-right">
            {{ t('exams.take.see_result') }}
          </UiButton>
        </template>
      </UiEmptyState>
    </UiCard>

    <!-- No questions -->
    <UiCard v-else-if="exam.total === 0" class="mx-auto max-w-lg">
      <UiEmptyState
        icon="help"
        :title="t('exams.take.no_questions_title')"
        :description="t('exams.take.no_questions_body')"
      >
        <template #actions>
          <UiButton href="/exams" variant="secondary" icon="arrow-left">{{
            t('exams.take.back')
          }}</UiButton>
        </template>
      </UiEmptyState>
    </UiCard>

    <div v-else class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
      <div class="min-w-0 space-y-5">
        <p
          v-if="session.notice"
          role="note"
          class="flex items-start gap-2.5 rounded-tile bg-[var(--color-info-soft)] px-4 py-3 text-[0.8125rem] leading-relaxed text-[var(--color-info-ink)]"
        >
          <Icon name="info" class="mt-0.5 size-4 shrink-0" />
          {{ session.notice }}
        </p>

        <!-- The viewer stays mounted across questions; it is only shown for spatial ones. -->
        <div
          v-if="hasSpatial"
          v-show="isSpatial"
          class="overflow-hidden rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface)] shadow-[var(--shadow-card)]"
        >
          <ViewerStage
            ref="stage"
            :organ="viewerOrgan"
            mode="quiz"
            :show-callout="false"
            :reduced-motion="reducedMotion"
            class="aspect-[4/3] w-full sm:aspect-[16/10]"
            @picked="onPicked"
          />
        </div>

        <UiCard
          v-if="exam.current.value"
          padding="lg"
          class="atelier-fade-in"
          :key="exam.current.value.id"
        >
          <ExamQuestionCard
            :question="exam.current.value"
            :number="exam.index.value + 1"
            :total="exam.total"
            :structures="structures"
            :choice="exam.choices[exam.current.value.id]"
            :disabled="exam.locked.value || exam.saving.value"
            :saving="exam.saving.value"
            :feedback="exam.currentFeedback.value"
            :practice="exam.isPractice"
            :organ-name="currentOrgan?.name ?? null"
            @choose-option="chooseOption"
            @choose-structure="chooseStructure"
            @submit-text="submitText"
          />

          <p
            v-if="errorText"
            role="alert"
            class="mt-5 flex items-start gap-2 rounded-tile bg-[var(--color-danger-soft)] px-4 py-3 text-ui text-[var(--color-danger-ink)]"
          >
            <Icon name="alert" class="mt-0.5 size-4 shrink-0" />
            {{ errorText }}
          </p>

          <p
            v-else-if="exam.saving.value && !exam.isPractice"
            class="mt-5 text-[0.8125rem] text-[var(--color-ink-soft)]"
            aria-live="polite"
          >
            {{ t('exams.take.saving') }}
          </p>
        </UiCard>

        <div
          v-if="exam.isPractice && exam.saving.value && !exam.currentFeedback.value"
          aria-hidden="true"
        >
          <UiSkeleton height="7rem" rounded="card" />
        </div>

        <PracticeFeedbackCard
          v-if="exam.isPractice && exam.currentFeedback.value"
          :key="`feedback-${exam.current.value?.id}`"
          :feedback="exam.currentFeedback.value"
          :is-last="exam.isLast.value"
          :correct-structure-name="correctStructureName"
          @continue="onContinue"
        />

        <!-- Prev / flag / next -->
        <!-- One row at every width: labels shorten on a phone rather than wrap. -->
        <div class="flex items-center justify-between gap-2 sm:gap-3">
          <UiButton
            variant="secondary"
            icon="arrow-left"
            :disabled="exam.isFirst.value"
            :aria-label="t('exams.take.previous_label')"
            @click="exam.prev()"
          >
            <span class="hidden sm:inline">{{ t('exams.take.previous') }}</span>
          </UiButton>

          <UiButton
            v-if="exam.current.value"
            :variant="exam.flagged[exam.current.value.id] ? 'soft' : 'ghost'"
            icon="flag"
            :aria-pressed="exam.flagged[exam.current.value.id] ? 'true' : 'false'"
            @click="toggleFlag"
          >
            <template v-if="exam.flagged[exam.current.value.id]">{{
              t('exams.take.flagged')
            }}</template>
            <template v-else>
              <span class="sm:hidden">{{ t('exams.take.flag') }}</span>
              <span class="hidden sm:inline">{{ t('exams.take.flag_for_review') }}</span>
            </template>
          </UiButton>

          <UiButton
            v-if="!exam.isLast.value"
            variant="secondary"
            icon-right="arrow-right"
            @click="exam.next()"
          >
            {{ t('exams.take.next') }}
          </UiButton>
          <UiButton v-else icon-right="send" @click="submitOpen = true">
            {{ exam.isPractice ? t('exams.take.finish') : t('exams.take.review_submit') }}
          </UiButton>
        </div>
      </div>

      <!-- Navigator -->
      <aside class="space-y-4 lg:sticky lg:top-32 lg:self-start">
        <UiCard padding="sm">
          <button
            type="button"
            class="flex w-full cursor-pointer items-center justify-between gap-2 text-left lg:pointer-events-none lg:cursor-default"
            :aria-expanded="navigatorOpen ? 'true' : 'false'"
            aria-controls="exam-navigator"
            @click="navigatorOpen = !navigatorOpen"
          >
            <span class="atelier-eyebrow">{{ t('exams.take.questions') }}</span>
            <span class="flex items-center gap-2">
              <UiBadge v-if="exam.flaggedCount.value > 0" tone="warning" size="sm" icon="flag">
                {{ n(exam.flaggedCount.value) }}
              </UiBadge>
              <Icon
                name="chevron-down"
                class="size-4 text-[var(--color-ink-soft)] transition-transform lg:hidden"
                :class="navigatorOpen ? 'rotate-180' : ''"
              />
            </span>
          </button>
          <div
            id="exam-navigator"
            class="mt-4"
            :class="navigatorOpen ? 'block' : 'hidden lg:block'"
          >
            <QuestionNavigator
              :questions="exam.questions"
              :index="exam.index.value"
              :answered="exam.answered"
              :flagged="exam.flagged"
              :feedback="exam.isPractice ? exam.feedback : undefined"
              @go="exam.goTo"
            />
          </div>
        </UiCard>

        <UiCard v-if="exam.isPractice" tone="sunk" padding="sm">
          <p class="atelier-eyebrow">{{ t('exams.take.practice_score') }}</p>
          <p class="atelier-display mt-1 text-[1.75rem] font-semibold tabular-nums">
            {{ n(exam.correctSoFar.value)
            }}<span class="text-[1rem] text-[var(--color-ink-soft)]">
              / {{ n(Object.keys(exam.feedback).length) }}</span
            >
          </p>
        </UiCard>

        <UiCard tone="sunk" padding="sm" class="hidden sm:block">
          <p class="atelier-eyebrow mb-2 flex items-center gap-1.5">
            <Icon name="keyboard" class="size-3.5" /> {{ t('exams.take.shortcuts') }}
          </p>
          <dl
            class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1.5 text-[0.8125rem] text-[var(--color-ink-soft)]"
          >
            <dt><kbd class="exam-kbd">1</kbd>–<kbd class="exam-kbd">4</kbd></dt>
            <dd>{{ t('exams.take.shortcut_choose') }}</dd>
            <dt><kbd class="exam-kbd">←</kbd> <kbd class="exam-kbd">→</kbd></dt>
            <dd>{{ t('exams.take.shortcut_move') }}</dd>
            <dt><kbd class="exam-kbd">F</kbd></dt>
            <dd>{{ t('exams.take.shortcut_flag') }}</dd>
          </dl>
        </UiCard>

        <p v-if="!proctored" class="px-1 text-[0.75rem] text-[var(--color-ink-muted)]">
          <Link href="/exams" class="underline underline-offset-2 hover:text-[var(--color-ink)]">
            {{ t('exams.take.leave') }}
          </Link>
          {{ exam.isPractice ? t('exams.take.leave_practice') : t('exams.take.leave_exam') }}
        </p>
      </aside>
    </div>
  </div>

  <SubmitDialog
    v-model:open="submitOpen"
    :total="exam.total"
    :answered="exam.answeredCount.value"
    :flagged="exam.flaggedCount.value"
    :submitting="exam.submitting.value"
    :practice="exam.isPractice"
    :error="errorText"
    @confirm="finish()"
  />

  <ProctoringCheck
    v-if="proctored"
    v-model:open="checkOpen"
    :proctoring="proctoring"
    :title="session.title"
    :starting="beginning"
    @begin="beginProctored"
    @leave="leave"
  />
</template>

<style scoped>
.exam-kbd {
  display: inline-flex;
  min-width: 1.35rem;
  justify-content: center;
  border-radius: 0.375rem;
  border: 1px solid var(--color-hairline-strong);
  background: var(--color-surface);
  padding: 0 0.3rem;
  font-family: var(--font-ui);
  font-size: 0.6875rem;
  font-weight: 600;
  color: var(--color-ink);
}
</style>
