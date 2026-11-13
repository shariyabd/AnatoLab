<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiCard, UiProgressRing } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { MissionOutcome } from '@/types/missions'

/**
 * The score, and one sentence about the run.
 *
 * `feedback` is templated server-side from the outcomes — never generated —
 * for the reason docs/architecture.md §10 gives about
 * `RecommendationService`'s reason line: a sentence that summarises a score has
 * to be right every time, and it is cheaper to write it than to validate it.
 *
 * It carries correctness on purpose, and this is one of the two places allowed
 * to: the run has already been scored and written server-side, and the reveal
 * is docs/architecture.md §9's specified response.
 */
const props = defineProps<{
  outcome: MissionOutcome
  maxScore: number
}>()

const { t, n } = useI18n()

const percent = computed(() =>
  props.maxScore === 0 ? 0 : Math.round((props.outcome.score / props.maxScore) * 100),
)
</script>

<template>
  <!--
    role="status": an outcome confirmation, announced when the reader reaches a
    natural break. "alert" would interrupt mid-sentence.
  -->
  <UiCard
    role="status"
    padding="md"
    :tone="outcome.completed ? 'accent' : 'surface'"
    class="relative overflow-hidden motion-safe:[animation:atelier-pop-in_var(--duration-slow)_var(--ease-atelier)_both]"
  >
    <div class="flex items-center gap-4">
      <UiProgressRing
        :value="outcome.score"
        :max="Math.max(maxScore, 1)"
        :size="76"
        :stroke="7"
        :tone="outcome.completed ? 'success' : percent >= 50 ? 'accent' : 'warning'"
        :show-value="false"
        :label="t('missions.summary.score_label')"
      >
        <Icon
          v-if="outcome.completed"
          name="trophy"
          class="size-7 text-[var(--color-success-ink)] motion-safe:[animation:atelier-pop-in_var(--duration-slow)_var(--ease-atelier)_both]"
        />
        <span v-else class="text-[0.9375rem] font-semibold tabular-nums">{{
          n(percent / 100, { style: 'percent' })
        }}</span>
      </UiProgressRing>

      <div class="min-w-0">
        <p
          class="font-display text-[1.375rem] leading-tight font-semibold"
          :class="outcome.completed ? 'text-[var(--color-success-ink)]' : 'text-[var(--color-ink)]'"
        >
          <template v-if="outcome.completed">{{ t('missions.summary.complete') }}</template>
          <template v-else>{{ t('missions.summary.recorded') }}</template>
        </p>
        <p class="mt-1 font-display text-[1.75rem] leading-none font-semibold tabular-nums">
          {{ n(outcome.score)
          }}<span class="text-[1rem] text-[var(--color-ink-muted)]">{{
            t('missions.summary.score_of', { max: maxScore })
          }}</span>
        </p>
      </div>
    </div>

    <p class="mt-4 font-body text-body leading-relaxed text-[var(--color-ink)]">
      {{ outcome.feedback }}
    </p>

    <p class="mt-1 text-[0.8125rem] text-[var(--color-ink-soft)]">
      {{
        t('missions.summary.steps_correct', {
          correct: outcome.correctCount,
          total: outcome.perStep.length,
        })
      }}
    </p>
  </UiCard>
</template>
