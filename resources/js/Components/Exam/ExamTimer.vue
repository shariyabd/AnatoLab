<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import type { TimerLevel } from '@/composables/useExamTimer'
import { useI18n } from '@/i18n'

/**
 * The countdown pill. Colour carries the level, and so does the icon and the
 * wording for assistive tech — the live region only speaks when the level
 * changes, never once a second.
 */
const props = defineProps<{
  formatted: string
  level: TimerLevel
  remaining: number
}>()

const { t, n } = useI18n()

/** "12:05" with the locale's digits (Bangla digits under bn). */
const display = computed(() => props.formatted.replace(/\d/g, (digit) => n(Number(digit))))

const tone = computed(() => {
  if (props.level === 'danger') {
    return 'bg-[var(--color-danger-soft)] text-[var(--color-danger-ink)] ring-1 ring-[var(--color-danger-ink)]/30'
  }
  if (props.level === 'warning') {
    return 'bg-[var(--color-warning-soft)] text-[var(--color-warning-ink)]'
  }

  return 'bg-[var(--color-surface-sunk)] text-[var(--color-ink)]'
})

const announcement = computed(() => {
  if (props.level === 'danger') return t('exams.timer.danger')
  if (props.level === 'warning') return t('exams.timer.warning')

  return ''
})
</script>

<template>
  <div
    class="inline-flex h-10 items-center gap-2 rounded-full px-4 font-semibold tabular-nums transition-colors duration-[var(--duration-base)]"
    :class="[tone, level === 'danger' ? 'exam-timer--danger' : '']"
    role="timer"
    :aria-label="t('exams.timer.label', { time: display })"
  >
    <Icon :name="level === 'normal' ? 'timer' : 'hourglass'" class="size-4" />
    <span>{{ display }}</span>
    <span class="sr-only" aria-live="polite">{{ announcement }}</span>
  </div>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
  .exam-timer--danger {
    animation: exam-timer-pulse 1s var(--ease-atelier) infinite;
  }
}

@keyframes exam-timer-pulse {
  50% {
    box-shadow: 0 0 0 4px color-mix(in srgb, var(--color-danger-ink) 16%, transparent);
  }
}
</style>
