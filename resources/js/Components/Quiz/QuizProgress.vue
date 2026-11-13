<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '@/i18n'

/**
 * Where the student is in the round, and how it is going.
 *
 * Displays only (invariant 8): every number is passed in already computed.
 */
const props = defineProps<{
  index: number
  total: number
  correctCount: number
  answeredCount: number
  accentColor: string
}>()

const { t } = useI18n()

const position = computed(() => Math.min(props.index + 1, props.total))
const percent = computed(() => (props.total === 0 ? 0 : (props.answeredCount / props.total) * 100))
</script>

<template>
  <div>
    <div class="flex items-baseline justify-between gap-3 text-[0.8125rem]">
      <span class="font-medium text-[var(--color-ink)]">
        {{ t('quiz.progress.question', { position }) }}
        <span class="text-[var(--color-ink-muted)]">{{
          t('quiz.progress.of_total', { total })
        }}</span>
      </span>
      <span class="text-[var(--color-success-ink)] tabular-nums">{{
        t('quiz.progress.correct', { count: correctCount })
      }}</span>
    </div>

    <!--
      aria-hidden: the bar restates the sentence above it, and a screen reader
      announcing both reads the same fact twice per question.
    -->
    <div
      aria-hidden="true"
      class="mt-2 h-1.5 overflow-hidden rounded-full bg-[var(--color-surface-sunk)]"
    >
      <div
        class="h-full rounded-full transition-[width] duration-[var(--duration-slow)] ease-[var(--ease-atelier)] motion-reduce:transition-none"
        :style="{ width: `${String(percent)}%`, backgroundColor: accentColor }"
      />
    </div>
  </div>
</template>
