<script setup lang="ts">
import { computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import {
  UiBadge,
  UiButton,
  UiCard,
  UiEmptyState,
  UiPageHeader,
  UiProgressRing,
} from '@/Components/Ui'
import type { QuizCard, QuizStatDto } from '@/types/quiz'
import { useI18n } from '@/i18n'

/**
 * The quiz picker.
 *
 * Every card here is an organ that can currently ask at least one answerable
 * question — `AssessmentService::listQuizzes()` builds the list from the same
 * query that serves the round, so a card can never open onto a 404.
 *
 * `stats` is the student's own record per organ (QuizStatsService), keyed by
 * slug; an organ never answered on is absent. "Take as exam" hands over to the
 * timed exam flow at /exams, with the organ in the query string for that page
 * to preselect.
 */
const props = withDefaults(
  defineProps<{
    quizzes: QuizCard[]
    stats?: Readonly<Record<string, QuizStatDto>> | readonly never[]
  }>(),
  { stats: () => ({}) },
)

const { t, n } = useI18n()

function statFor(slug: string): QuizStatDto | null {
  const stats = props.stats as Readonly<Record<string, QuizStatDto | undefined>>
  return Array.isArray(props.stats) ? null : (stats[slug] ?? null)
}

const totalQuestions = computed(() =>
  props.quizzes.reduce((sum, quiz) => sum + quiz.questionCount, 0),
)

function toneFor(percent: number): 'success' | 'accent' | 'warning' {
  if (percent >= 70) return 'success'
  if (percent >= 40) return 'accent'
  return 'warning'
}
</script>

<template>
  <Head :title="t('quiz.head_title')" />

  <div>
    <UiPageHeader
      :eyebrow="t('quiz.index.eyebrow')"
      :title="t('quiz.index.title')"
      :lead="t('quiz.index.lead')"
    >
      <template #actions>
        <UiButton variant="secondary" icon="award" href="/exams">{{
          t('quiz.index.exams_link')
        }}</UiButton>
      </template>
    </UiPageHeader>

    <p v-if="quizzes.length > 0" class="mb-5 text-[0.8125rem] text-[var(--color-ink-soft)]">
      {{ t('quiz.index.organ_count', { count: quizzes.length }) }} ·
      {{ t('quiz.index.question_count', { count: totalQuestions }) }}
    </p>

    <ul v-if="quizzes.length > 0" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      <li v-for="quiz in quizzes" :key="quiz.slug">
        <UiCard padding="none" class="group flex h-full flex-col overflow-hidden">
          <div class="flex items-start gap-4 p-5">
            <div
              class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-tile bg-[var(--color-surface-sunk)] sm:size-20"
              aria-hidden="true"
            >
              <img
                v-if="quiz.thumbnailUrl"
                :src="quiz.thumbnailUrl"
                alt=""
                loading="lazy"
                decoding="async"
                class="size-full object-contain p-1 transition-transform duration-[var(--duration-slow)] ease-[var(--ease-atelier)] group-hover:scale-105 motion-reduce:transform-none"
              />
              <span
                v-else
                class="size-6 rounded-full"
                :style="{ backgroundColor: quiz.accentColor }"
              />
            </div>

            <div class="min-w-0 flex-1">
              <h2 class="font-display text-[1.25rem] leading-snug font-semibold">
                {{ quiz.name }}
              </h2>
              <p v-if="quiz.bodySystem" class="text-[0.8125rem] text-[var(--color-ink-soft)]">
                {{ quiz.bodySystem.name }}
              </p>
              <div class="mt-2 flex flex-wrap gap-1.5">
                <UiBadge size="sm" icon="help">
                  {{ t('quiz.index.question_count', { count: quiz.questionCount }) }}
                </UiBadge>
              </div>
            </div>

            <div class="flex shrink-0 flex-col items-center gap-1">
              <template v-if="statFor(quiz.slug)?.bestAccuracy != null">
                <UiProgressRing
                  :value="statFor(quiz.slug)?.bestAccuracy ?? 0"
                  :size="52"
                  :stroke="5"
                  :tone="toneFor(statFor(quiz.slug)?.bestAccuracy ?? 0)"
                  :label="t('quiz.index.best_label', { name: quiz.name })"
                >
                  {{ n((statFor(quiz.slug)?.bestAccuracy ?? 0) / 100, { style: 'percent' }) }}
                </UiProgressRing>
                <span class="text-[0.6875rem] whitespace-nowrap text-[var(--color-ink-muted)]">{{
                  t('quiz.index.best_caption')
                }}</span>
              </template>
              <template v-else>
                <span
                  class="flex size-[52px] items-center justify-center rounded-full border border-dashed border-[var(--color-hairline-strong)] text-[var(--color-ink-muted)]"
                  aria-hidden="true"
                >
                  <Icon name="sparkles" class="size-5" />
                </span>
                <span
                  class="max-w-[4.5rem] text-center text-[0.6875rem] leading-tight text-[var(--color-ink-muted)]"
                  >{{ t('quiz.index.not_tried') }}</span
                >
              </template>
            </div>
          </div>

          <p
            v-if="statFor(quiz.slug) && (statFor(quiz.slug)?.answered ?? 0) > 0"
            class="px-5 text-[0.75rem] text-[var(--color-ink-soft)]"
          >
            {{
              t('quiz.index.record', {
                correct: statFor(quiz.slug)?.correct ?? 0,
                answered: statFor(quiz.slug)?.answered ?? 0,
              })
            }}
            <template v-if="statFor(quiz.slug)?.bestExamPercent != null">
              ·
              {{
                t('quiz.index.best_exam', {
                  percent: n((statFor(quiz.slug)?.bestExamPercent ?? 0) / 100, {
                    style: 'percent',
                  }),
                })
              }}
            </template>
          </p>

          <div class="mt-auto flex flex-wrap gap-2 p-5 pt-4">
            <UiButton :href="`/quizzes/${quiz.slug}`" icon="play" size="sm">{{
              t('quiz.index.practise')
            }}</UiButton>
            <UiButton
              :href="`/exams?scope=organ&slug=${encodeURIComponent(quiz.slug)}&mode=exam`"
              variant="secondary"
              icon="timer"
              size="sm"
            >
              {{ t('quiz.index.take_exam') }}
            </UiButton>
          </div>
        </UiCard>
      </li>
    </ul>

    <UiEmptyState
      v-else
      icon="help"
      :title="t('quiz.index.empty_title')"
      :description="t('quiz.index.empty_body')"
    >
      <template #actions>
        <UiButton href="/explore" icon="compass">{{ t('quiz.index.explore') }}</UiButton>
      </template>
    </UiEmptyState>
  </div>
</template>
