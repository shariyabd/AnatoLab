<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '@/i18n'
import type { SystemMasteryDto } from '@/types/progress'

/**
 * One row of PRD §15's per-system table.
 *
 * The bar is labelled with the number as well as drawn, and carries a
 * `progressbar` role: a percentage conveyed only by bar width is unreadable to
 * a screen reader and unreliable for anyone with low colour contrast
 * (docs/engineering.md §11 item 8).
 *
 * The coverage line is the honest half of the score. "51%" on its own reads as
 * a grade; "51% · 3 of 11 structures seen" reads as a map of what is left.
 */
const props = defineProps<{ system: SystemMasteryDto }>()

const { t, n } = useI18n()

const percent = computed(() => Math.min(Math.max(Math.round(props.system.score), 0), 100))
</script>

<template>
  <div class="space-y-1.5">
    <div class="flex items-baseline justify-between gap-3">
      <span class="text-[0.9375rem] font-medium">{{ system.name }}</span>
      <span class="text-[0.875rem] font-semibold tabular-nums">{{
        n(percent / 100, { style: 'percent', maximumFractionDigits: 0 })
      }}</span>
    </div>

    <div
      class="h-2 w-full overflow-hidden rounded-full bg-[var(--color-surface-sunk)]"
      role="progressbar"
      :aria-label="t('progress.mastery.aria', { name: system.name })"
      :aria-valuenow="percent"
      aria-valuemin="0"
      aria-valuemax="100"
    >
      <div
        class="h-full rounded-full bg-[var(--color-accent-strong)] transition-[width] duration-700 ease-[var(--ease-atelier)]"
        :style="{ width: `${String(percent)}%` }"
      />
    </div>

    <p class="text-[0.75rem] text-[var(--color-ink-muted)]">
      <template v-if="system.attempts === 0">{{ t('progress.mastery.not_started') }}</template>
      <template v-else>
        {{
          t('progress.mastery.detail', {
            correct: system.correctAttempts,
            attempts: system.attempts,
            covered: system.coveredStructures,
            total: system.totalStructures,
          })
        }}
      </template>
    </p>
  </div>
</template>
