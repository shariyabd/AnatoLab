<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '@/i18n'

/**
 * How far through a lesson the student is.
 *
 * Takes the percentage rather than deriving it: the server owns that number
 * (LessonService::recordStepProgress), and computing a second one here would
 * give the page two answers that disagree after a failed save.
 */
const props = withDefaults(defineProps<{ percent: number; label?: string; complete?: boolean }>(), {
  label: undefined,
  complete: false,
})

const { t } = useI18n()

const clamped = computed(() => Math.min(Math.max(Math.round(props.percent), 0), 100))
</script>

<template>
  <div
    class="h-1.5 w-full overflow-hidden rounded-full bg-[var(--color-surface-sunk)]"
    role="progressbar"
    :aria-label="label ?? t('lessons.show.progress_bar_default')"
    :aria-valuenow="clamped"
    aria-valuemin="0"
    aria-valuemax="100"
  >
    <div
      class="h-full rounded-full transition-[width] duration-[var(--duration-slow)] ease-[var(--ease-atelier)] motion-reduce:transition-none"
      :class="complete ? 'bg-[var(--color-success-ink)]' : 'bg-[var(--color-accent-strong)]'"
      :style="{ width: `${String(clamped)}%` }"
    />
  </div>
</template>
