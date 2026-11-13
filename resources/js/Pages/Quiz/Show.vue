<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import ViewerStage from '@/Components/Anatomy/ViewerStage.vue'
import FeedbackCard from '@/Components/Quiz/FeedbackCard.vue'
import QuestionCard from '@/Components/Quiz/QuestionCard.vue'
import QuizProgress from '@/Components/Quiz/QuizProgress.vue'
import RoundSummary from '@/Components/Quiz/RoundSummary.vue'
import VerdictPanel from '@/Components/Quiz/VerdictPanel.vue'
import { UiButton, UiCard } from '@/Components/Ui'
import { usePrefersReducedMotion } from '@/composables/usePrefersReducedMotion'
import { useQuiz } from '@/composables/useQuiz'
import { useSound } from '@/composables/useSound'
import { useI18n } from '@/i18n'
import type { QuizDto, StructureDto, StructureId } from '@/types/quiz'

/**
 * One round of a quiz — PRD §12 and handover 07, restyled and reworked in
 * handover 18 (W2-PAGES-B).
 *
 * The page follows the mounting pattern `ViewerStage` documents: one viewer,
 * constructed once, never remounted, driven through the exposed commands, with
 * lane chrome in the `overlay` slot.
 *
 * **The viewer holds no answer state.** It is told to flash a marker only
 * after the server has graded the attempt, never before. `mode="quiz"` makes a
 * click report `structure:picked` without changing selection, and the callout
 * is off because a callout naming the structure under the cursor would answer
 * every spatial question.
 *
 * **A miss reveals the answer in green**, and the verdict stays on screen
 * until the student continues (Continue, or Enter) — no auto-advance. At the
 * end, the round is reviewed question by question.
 *
 * The page is usable with no WebGL at all: the question, hint, explanation and
 * the structure list are DOM (docs/architecture.md §5.4 rule 5).
 */
const props = defineProps<{
  quiz: QuizDto
}>()

const { t, intlLocale } = useI18n()

const stage = useTemplateRef<InstanceType<typeof ViewerStage>>('stage')
const prefersReducedMotion = usePrefersReducedMotion()
const { play } = useSound()

const round = useQuiz(props.quiz)

const organ = computed(() => props.quiz.organ)
const structures = computed<readonly StructureDto[]>(() => props.quiz.organ.structures)

/** Locally remembered so the picked option reads as selected while grading. */
const selectedOptionId = ref<string | null>(null)

const answering = computed(() => round.phase.value === 'answering')
const finished = computed(() => round.phase.value === 'finished')

const correctStructure = computed<StructureDto | null>(() => {
  const id = round.verdict.value?.correctStructureId
  if (id === undefined || id === null) return null
  return structures.value.find((structure) => structure.id === id) ?? null
})

/** The right answer in words for the verdict panel, from the latest review entry. */
const correctAnswer = computed(() => {
  const latest = round.history.value[round.history.value.length - 1]
  return round.verdict.value === null ? null : (latest?.correctAnswer ?? null)
})

/**
 * The one place the viewer is told anything about correctness, and it happens
 * strictly downstream of a server verdict.
 */
watch(round.reveal, (reveal) => {
  if (reveal === null) return

  const correct = round.verdict.value?.isCorrect ?? false
  play(correct ? 'correct' : 'wrong')

  if (reveal.picked !== null) {
    stage.value?.flashStructure(reveal.picked, correct)
  }

  // On a miss, also ring the right one green — including when the student
  // answered from the list and never picked a marker at all.
  if (!correct && reveal.correct !== null && reveal.correct !== reveal.picked) {
    stage.value?.flashStructure(reveal.correct, true)
  }
})

watch(round.current, () => {
  selectedOptionId.value = null
})

watch(finished, (done) => {
  if (done && round.total.value > 0) play('complete')
})

function onPicked(structure: StructureDto): void {
  if (!answering.value) return
  void round.answer({ structureId: structure.id })
}

function onPickStructure(structureId: StructureId): void {
  if (!answering.value) return
  void round.answer({ structureId })
}

function onPickOption(optionId: string): void {
  if (!answering.value) return
  selectedOptionId.value = optionId
  void round.answer({ optionId })
}

function onAnswerText(text: string): void {
  if (!answering.value) return
  void round.answer({ text })
}

function goAgain(): void {
  round.restart()
  stage.value?.resetView()
}

/**
 * Enter continues once a verdict is showing. A focused button already turns
 * Enter into its own click, so the page leaves those alone.
 */
function onKeydown(event: KeyboardEvent): void {
  if (event.key !== 'Enter' || !round.canContinue.value) return

  const target = event.target
  if (
    target instanceof HTMLElement &&
    target.closest('button, a, input, textarea, select, [contenteditable="true"]') !== null
  ) {
    return
  }

  event.preventDefault()
  round.advance()
}

onMounted(() => window.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown))
</script>

<template>
  <Head :title="t('quiz.show_head_title', { organ: quiz.organ.name })" />

  <div class="atelier-fade-in space-y-6">
    <header class="space-y-2">
      <Link
        href="/quizzes"
        class="inline-flex items-center gap-1.5 text-[0.8125rem] font-medium text-[var(--color-ink-soft)] transition-colors hover:text-[var(--color-ink)]"
      >
        <Icon name="arrow-left" class="size-4" />
        {{ t('quiz.show.all_quizzes') }}
      </Link>
      <SectionLabel :dot-color="quiz.organ.accentColor">{{ t('quiz.show.eyebrow') }}</SectionLabel>
      <h1
        class="font-display text-[2rem] leading-[1.1] font-semibold tracking-[-0.015em] sm:text-[2.5rem]"
      >
        {{ quiz.title }}
      </h1>
    </header>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,24rem)] lg:gap-6">
      <UiCard padding="none" class="self-start overflow-hidden lg:sticky lg:top-24">
        <ViewerStage
          ref="stage"
          :organ="organ"
          mode="quiz"
          :show-callout="false"
          :reduced-motion="prefersReducedMotion"
          class="aspect-[4/3] w-full"
          @picked="onPicked"
        >
          <template #overlay>
            <FeedbackCard
              v-if="round.verdict.value && !finished"
              :verdict="round.verdict.value"
              :correct-structure="correctStructure"
            />
          </template>
        </ViewerStage>
      </UiCard>

      <div class="min-w-0 space-y-4">
        <QuizProgress
          v-if="!finished"
          :index="round.index.value"
          :total="round.total.value"
          :correct-count="round.correctCount.value"
          :answered-count="round.answeredCount.value"
          :accent-color="quiz.organ.accentColor"
        />

        <template v-if="round.current.value">
          <QuestionCard
            :question="round.current.value"
            :structures="structures"
            :disabled="!answering"
            :hint-shown="round.hintShown.value"
            :selected-option-id="selectedOptionId"
            :verdict="round.verdict.value"
            @pick-option="onPickOption"
            @pick-structure="onPickStructure"
            @answer-text="onAnswerText"
            @show-hint="round.showHint"
          />

          <p
            v-if="round.phase.value === 'revealing' && !round.verdict.value"
            role="status"
            class="flex items-center gap-2 text-[0.8125rem] text-[var(--color-ink-soft)]"
          >
            <Icon name="loader" class="size-4 animate-spin motion-reduce:animate-none" />
            {{ t('quiz.show.checking') }}
          </p>

          <VerdictPanel
            v-if="round.verdict.value"
            :key="`verdict-${round.index.value}`"
            :verdict="round.verdict.value"
            :correct-answer="correctAnswer"
            :is-last="round.isLast.value"
            @continue="round.advance"
          />
        </template>

        <RoundSummary
          v-else
          :correct-count="round.correctCount.value"
          :total="round.total.value"
          :review="round.history.value"
        >
          <div class="flex flex-wrap gap-2">
            <UiButton icon="refresh" @click="goAgain">{{ t('quiz.show.go_again') }}</UiButton>
            <UiButton variant="secondary" icon="award" href="/exams">{{
              t('quiz.show.take_exam')
            }}</UiButton>
            <UiButton variant="ghost" icon="compass" :href="`/explore/${quiz.organ.slug}`">
              {{
                t('quiz.show.explore_organ', {
                  organ: quiz.organ.name.toLocaleLowerCase(intlLocale),
                })
              }}
            </UiButton>
          </div>
        </RoundSummary>

        <p
          v-if="round.error.value"
          role="alert"
          class="rounded-tile bg-[var(--color-danger-soft)] px-4 py-3 text-[0.8125rem] text-[var(--color-danger-ink)]"
        >
          {{ round.error.value }}
        </p>
      </div>
    </div>
  </div>
</template>
