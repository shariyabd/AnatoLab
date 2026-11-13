<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import DebriefCard from '@/Components/Exam/DebriefCard.vue'
import IntegritySummary from '@/Components/Exam/IntegritySummary.vue'
import OrganBreakdown from '@/Components/Exam/OrganBreakdown.vue'
import ReviewList from '@/Components/Exam/ReviewList.vue'
import WeakStructures from '@/Components/Exam/WeakStructures.vue'
import { UiBadge, UiButton, UiCard, UiEmptyState, UiProgressRing, UiStat } from '@/Components/Ui'
import { useExamResult } from '@/composables/useExamResult'
import { usePrefersReducedMotion } from '@/composables/usePrefersReducedMotion'
import { useSound } from '@/composables/useSound'
import { useI18n } from '@/i18n'
import type { ExamResult } from '@/types/exams'

/**
 * The result of a submitted session — handover 18, contract C2.
 *
 * Score ring, pass/fail, time and accuracy, per-organ bars, weak structures
 * with actions, the integrity summary for proctored sittings, the full review,
 * the Examiner's debrief (C3, hidden if unavailable) and the certificate CTA.
 * Everything here arrived with the page; only the debrief and "Add to
 * flashcards" make requests, both through useExamResult.
 */
const props = defineProps<{ result: ExamResult }>()

const { play } = useSound()
const { t, n } = useI18n()

/** Certificates need at least this many questions (AssessmentSessionService). */
const CERTIFICATE_MIN_QUESTIONS = 10

function percentOf(value: number): string {
  return n(Math.round(value) / 100, { style: 'percent' })
}
const reducedMotion = usePrefersReducedMotion()
const followUp = useExamResult(props.result.id)

const percent = computed(() => Math.round(props.result.percent))
/** Marks needed to reach the pass mark on this paper. */
const marksToPass = computed(() =>
  Math.ceil((props.result.passMark / 100) * props.result.maxScore - 1e-9),
)

const headline = computed(() => {
  if (props.result.passed) {
    return percent.value === 100 ? t('exams.result.perfect') : t('exams.result.passed_headline')
  }

  return percent.value >= props.result.passMark - 15
    ? t('exams.result.close')
    : t('exams.result.not_this_time')
})
const questionCount = computed(() => props.result.review.length || props.result.maxScore)
const showIntegrity = computed(
  () =>
    props.result.mode === 'exam' &&
    (props.result.integrity.eventCount > 0 || props.result.integrity.flagged),
)
const certificateEligibleHint = computed(
  () => props.result.passed && props.result.certificate === null,
)

function formatDuration(total: number): string {
  const seconds = Math.max(0, Math.round(total))
  const hours = Math.floor(seconds / 3600)
  const minutes = Math.floor((seconds % 3600) / 60)
  const rest = seconds % 60

  const two = (value: number): string => n(value, { minimumIntegerDigits: 2 })

  if (hours > 0) return t('exams.result.duration_h', { hours: n(hours), minutes: two(minutes) })
  if (minutes > 0) {
    return t('exams.result.duration_m', { minutes: n(minutes), seconds: two(rest) })
  }

  return t('exams.result.duration_s', { seconds: n(rest) })
}

/** Eighteen pieces of paper, placed deterministically so the burst never reflows. */
const confetti = Array.from({ length: 18 }, (_, i) => ({
  left: `${String(8 + ((i * 53) % 84))}%`,
  delay: `${String((i % 6) * 70)}ms`,
  rotate: `${String((i * 47) % 360)}deg`,
  tone: [
    'var(--color-accent)',
    'var(--color-success-ink)',
    'var(--color-warning-ink)',
    'var(--color-info-ink)',
  ][i % 4],
}))

onMounted(() => {
  if (props.result.passed) play(props.result.certificate !== null ? 'achievement' : 'complete')
  void followUp.loadDebrief()
})
</script>

<template>
  <Head :title="t('exams.result.meta_title', { title: result.title })" />

  <div class="mx-auto max-w-6xl space-y-8">
    <!-- Hero -->
    <UiCard padding="lg" class="relative overflow-hidden">
      <div
        v-if="result.passed && !reducedMotion"
        class="pointer-events-none absolute inset-x-0 top-0 h-full"
        aria-hidden="true"
      >
        <span
          v-for="(piece, i) in confetti"
          :key="i"
          class="exam-confetti absolute top-0 block h-2.5 w-1.5 rounded-[1px]"
          :style="{
            left: piece.left,
            animationDelay: piece.delay,
            background: piece.tone,
            rotate: piece.rotate,
          }"
        />
      </div>

      <div class="relative flex flex-col items-center gap-6 text-center md:flex-row md:text-left">
        <div :class="result.passed && !reducedMotion ? 'exam-ring-pop' : ''">
          <UiProgressRing
            :value="percent"
            :size="168"
            :stroke="12"
            :tone="result.passed ? 'success' : 'danger'"
            :label="t('exams.result.ring_label', { percent: percentOf(percent) })"
          >
            <span class="flex flex-col items-center">
              <span class="atelier-display text-[2.5rem] leading-none font-semibold">{{
                percentOf(percent)
              }}</span>
              <span class="mt-1 text-[0.75rem] font-medium text-[var(--color-ink-soft)]">
                {{ t('exams.result.ring_pass', { percent: percentOf(result.passMark) }) }}
              </span>
            </span>
          </UiProgressRing>
        </div>

        <div class="min-w-0 flex-1 space-y-3">
          <div class="flex flex-wrap items-center justify-center gap-2 md:justify-start">
            <UiBadge
              :tone="result.passed ? 'success' : 'danger'"
              :icon="result.passed ? 'check-circle' : 'x-circle'"
            >
              {{ result.passed ? t('exams.result.passed') : t('exams.result.not_passed') }}
            </UiBadge>
            <UiBadge tone="neutral">{{ t(`exams.mode.${result.mode}`) }}</UiBadge>
          </div>
          <h1 class="atelier-display text-[2rem] leading-tight font-semibold sm:text-[2.5rem]">
            {{ headline }}
          </h1>
          <p class="text-[0.9375rem] text-[var(--color-ink-soft)]">
            {{
              t('exams.result.marks_line', {
                title: result.title,
                score: result.score,
                max: result.maxScore,
              })
            }}
          </p>
          <div class="flex flex-wrap justify-center gap-2 pt-1 md:justify-start">
            <UiButton v-if="result.certificate" :href="result.certificate.url" icon="award">
              {{ t('exams.result.view_certificate') }}
            </UiButton>
            <UiButton
              href="/exams"
              :variant="result.certificate ? 'secondary' : 'primary'"
              icon="refresh"
            >
              {{ t('exams.result.new_session') }}
            </UiButton>
          </div>
        </div>
      </div>
    </UiCard>

    <!-- Stats -->
    <UiCard padding="md">
      <div class="grid grid-cols-2 gap-x-4 gap-y-6 lg:grid-cols-4">
        <UiStat
          :label="t('exams.result.score')"
          :value="percentOf(percent)"
          icon="target"
          :tone="result.passed ? 'success' : 'danger'"
          :hint="t('exams.result.pass_mark_hint', { percent: percentOf(result.passMark) })"
        />
        <UiStat
          :label="t('exams.result.marks')"
          :value="t('exams.result.marks_value', { score: result.score, max: result.maxScore })"
          icon="check-circle"
          tone="info"
          :hint="t('exams.result.needed', { count: marksToPass })"
        />
        <UiStat
          :label="t('exams.result.time')"
          :value="formatDuration(result.durationSeconds)"
          icon="clock"
          tone="neutral"
        />
        <UiStat
          :label="t('exams.result.questions')"
          :value="n(questionCount)"
          icon="list"
          tone="accent"
        />
      </div>
    </UiCard>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
      <div class="min-w-0 space-y-6">
        <DebriefCard
          v-if="followUp.debriefState.value !== 'hidden'"
          :state="followUp.debriefState.value"
          :debrief="followUp.debrief.value"
        />

        <UiCard padding="lg">
          <template #header>
            <h2 class="atelier-display text-[1.25rem] font-semibold">
              {{ t('exams.result.review_title') }}
            </h2>
          </template>
          <ReviewList v-if="result.review.length > 0" :items="result.review" />
          <UiEmptyState v-else compact icon="list" :title="t('exams.result.no_review')" />
        </UiCard>
      </div>

      <aside class="space-y-6">
        <UiCard padding="md">
          <template #header>
            <h2 class="atelier-display text-[1.125rem] font-semibold">
              {{ t('exams.result.by_organ') }}
            </h2>
          </template>
          <OrganBreakdown
            v-if="result.byOrgan.length > 0"
            :organs="result.byOrgan"
            :pass-mark="result.passMark"
          />
          <UiEmptyState v-else compact icon="bar-chart" :title="t('exams.result.no_breakdown')" />
        </UiCard>

        <UiCard padding="md">
          <template #header>
            <h2 class="atelier-display text-[1.125rem] font-semibold">
              {{ t('exams.result.weak_title') }}
            </h2>
          </template>
          <WeakStructures
            v-if="result.weakStructures.length > 0"
            :structures="result.weakStructures"
            :flashcards-available="followUp.flashcardsAvailable.value"
            :flashcards="followUp.flashcards"
            @add="followUp.addToFlashcards"
          />
          <UiEmptyState
            v-else
            compact
            icon="sparkles"
            :title="t('exams.result.no_weak_title')"
            :description="t('exams.result.no_weak_body')"
          />
        </UiCard>

        <UiCard v-if="showIntegrity" padding="md">
          <template #header>
            <h2 class="atelier-display text-[1.125rem] font-semibold">
              {{ t('exams.result.integrity') }}
            </h2>
          </template>
          <IntegritySummary :integrity="result.integrity" />
        </UiCard>

        <UiCard v-if="result.certificate" tone="accent" padding="md">
          <div class="flex items-start gap-3">
            <Icon name="award" class="size-6 shrink-0 text-[var(--color-accent-ink)]" />
            <div class="space-y-2">
              <p class="atelier-display text-[1.125rem] font-semibold">
                {{ t('exams.result.certificate_ready') }}
              </p>
              <p class="text-[0.8125rem] text-[var(--color-ink-soft)]">
                {{ t('exams.result.verification_code') }}
                <span class="font-mono font-semibold text-[var(--color-ink)]">{{
                  result.certificate.code
                }}</span>
              </p>
              <UiButton :href="result.certificate.url" size="sm" icon="printer">{{
                t('exams.result.open_print')
              }}</UiButton>
            </div>
          </div>
        </UiCard>
        <UiCard v-else-if="certificateEligibleHint" tone="sunk" padding="md">
          <p class="flex items-start gap-2.5 text-[0.8125rem] text-[var(--color-ink-soft)]">
            <Icon name="award" class="mt-0.5 size-4 shrink-0" />
            {{ t('exams.result.certificate_rule', { count: CERTIFICATE_MIN_QUESTIONS }) }}
          </p>
        </UiCard>
      </aside>
    </div>
  </div>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
  .exam-confetti {
    opacity: 0;
    animation: exam-confetti-fall 1.8s var(--ease-atelier) forwards;
  }

  .exam-ring-pop {
    animation: atelier-pop-in var(--duration-slow) var(--ease-atelier) both;
  }
}

@keyframes exam-confetti-fall {
  0% {
    opacity: 0;
    transform: translateY(-12px) rotate(0deg);
  }
  15% {
    opacity: 1;
  }
  100% {
    opacity: 0;
    transform: translateY(220px) rotate(260deg);
  }
}
</style>
