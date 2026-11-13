<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiCard, UiProgressRing } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { QuizReviewItem } from '@/types/quiz'

/**
 * The end of a round: the score, and every question with what you answered,
 * what was right, and why.
 *
 * The score is a tally of server decisions, not a client-side grading
 * (invariant 4); the review is built from the same verdicts. Mastery is not
 * shown: it is recomputed in a queued job after the last attempt, so any
 * number here would be stale (docs/architecture.md §10).
 */
const props = withDefaults(
  defineProps<{
    correctCount: number
    total: number
    review?: readonly QuizReviewItem[]
  }>(),
  { review: () => [] },
)

const { t, n } = useI18n()

const percent = computed(() =>
  props.total === 0 ? 0 : Math.round((props.correctCount / props.total) * 100),
)

const message = computed(() => {
  if (props.total === 0) return t('quiz.summary.message_empty')
  const ratio = props.correctCount / props.total
  if (ratio === 1) return t('quiz.summary.message_perfect')
  if (ratio >= 0.7) return t('quiz.summary.message_solid')
  if (ratio >= 0.4) return t('quiz.summary.message_close')
  return t('quiz.summary.message_low')
})
</script>

<template>
  <section class="space-y-5" aria-labelledby="round-summary">
    <UiCard
      padding="md"
      class="motion-safe:[animation:atelier-pop-in_var(--duration-slow)_var(--ease-atelier)_both]"
    >
      <div class="flex items-center gap-5">
        <UiProgressRing
          :value="correctCount"
          :max="Math.max(total, 1)"
          :size="84"
          :stroke="7"
          :tone="percent >= 70 ? 'success' : percent >= 40 ? 'accent' : 'warning'"
          :label="t('quiz.summary.ring_label')"
        >
          {{ n(percent / 100, { style: 'percent' }) }}
        </UiProgressRing>
        <div class="min-w-0">
          <h2 id="round-summary" class="font-display text-[1.5rem] leading-tight font-semibold">
            {{ t('quiz.summary.title') }}
          </h2>
          <p class="mt-1 text-ui font-semibold tabular-nums">
            {{ t('quiz.summary.score_line', { correct: correctCount, total }) }}
          </p>
          <p class="mt-1 text-[0.8125rem] text-[var(--color-ink-soft)]">{{ message }}</p>
        </div>
      </div>

      <div class="mt-5">
        <slot />
      </div>
    </UiCard>

    <section v-if="review.length > 0" aria-labelledby="round-review" class="space-y-3">
      <h3 id="round-review" class="atelier-eyebrow">{{ t('quiz.summary.review_heading') }}</h3>

      <ol class="space-y-2.5">
        <li v-for="(item, position) in review" :key="`${item.question.id}-${position}`">
          <UiCard padding="sm" :tone="item.wasCorrect ? 'surface' : 'note'">
            <div class="flex items-start gap-3">
              <span
                class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full"
                :class="
                  item.wasCorrect
                    ? 'bg-[var(--color-success-soft)] text-[var(--color-success-ink)]'
                    : 'bg-[var(--color-danger-soft)] text-[var(--color-danger-ink)]'
                "
              >
                <Icon
                  :name="item.wasCorrect ? 'check' : 'x'"
                  :title="
                    item.wasCorrect
                      ? t('quiz.summary.icon_correct')
                      : t('quiz.summary.icon_incorrect')
                  "
                  class="size-3.5"
                />
              </span>
              <div class="min-w-0 space-y-1.5">
                <p class="text-ui font-medium text-[var(--color-ink)]">
                  {{ t('quiz.summary.item_number', { number: position + 1 }) }}
                  {{ item.question.question }}
                </p>
                <dl class="grid gap-x-3 gap-y-0.5 text-[0.8125rem] sm:grid-cols-[auto_1fr]">
                  <dt class="text-[var(--color-ink-muted)]">{{ t('quiz.summary.your_answer') }}</dt>
                  <dd
                    :class="
                      item.wasCorrect
                        ? 'text-[var(--color-success-ink)]'
                        : 'text-[var(--color-danger-ink)]'
                    "
                  >
                    {{ item.yourAnswer ?? t('quiz.summary.no_answer') }}
                    <span v-if="item.hintUsed" class="text-[var(--color-ink-muted)]">{{
                      t('quiz.summary.hinted')
                    }}</span>
                  </dd>
                  <template v-if="!item.wasCorrect && item.correctAnswer">
                    <dt class="text-[var(--color-ink-muted)]">{{ t('quiz.summary.correct') }}</dt>
                    <dd class="text-[var(--color-ink)]">{{ item.correctAnswer }}</dd>
                  </template>
                </dl>
                <p
                  v-if="item.explanation"
                  class="font-body text-[0.875rem] leading-relaxed text-[var(--color-ink-soft)]"
                >
                  {{ item.explanation }}
                </p>
              </div>
            </div>
          </UiCard>
        </li>
      </ol>
    </section>
  </section>
</template>
