<script setup lang="ts">
import { useI18n } from '@/i18n'
import type { ResultByOrgan } from '@/types/exams'

/** Per-organ accuracy bars. Each bar is a labelled meter, not a picture. */
defineProps<{ organs: readonly ResultByOrgan[]; passMark: number }>()

const { t, n } = useI18n()

function percentText(value: number): string {
  return n(Math.round(value) / 100, { style: 'percent' })
}

function tone(percent: number, passMark: number): string {
  if (percent >= passMark) return 'bg-[var(--color-success-ink)]'
  if (percent >= passMark - 20) return 'bg-[var(--color-warning-ink)]'

  return 'bg-[var(--color-danger-ink)]'
}
</script>

<template>
  <ul class="space-y-4" role="list">
    <li v-for="organ in organs" :key="organ.slug">
      <div class="mb-1.5 flex items-baseline justify-between gap-3 text-ui">
        <span class="font-medium">{{ organ.name }}</span>
        <span class="tabular-nums text-[var(--color-ink-soft)]">
          {{ t('exams.breakdown.ratio', { correct: organ.correct, total: organ.total }) }} ·
          <strong class="text-[var(--color-ink)]">{{ percentText(organ.percent) }}</strong>
        </span>
      </div>
      <div
        class="relative h-2.5 overflow-hidden rounded-full bg-[var(--color-surface-sunk)]"
        role="meter"
        :aria-label="t('exams.breakdown.accuracy', { organ: organ.name })"
        :aria-valuenow="Math.round(organ.percent)"
        aria-valuemin="0"
        aria-valuemax="100"
      >
        <div
          class="exam-bar h-full rounded-full"
          :class="tone(organ.percent, passMark)"
          :style="{ width: `${Math.max(2, Math.min(100, organ.percent))}%` }"
        />
        <span
          class="absolute top-0 h-full w-px bg-[var(--color-ink)]/40"
          :style="{ left: `${passMark}%` }"
          aria-hidden="true"
        />
      </div>
    </li>
  </ul>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
  .exam-bar {
    animation: exam-bar-grow 900ms var(--ease-atelier) both;
    transform-origin: left;
  }
}

@keyframes exam-bar-grow {
  from {
    transform: scaleX(0);
  }
}
</style>
