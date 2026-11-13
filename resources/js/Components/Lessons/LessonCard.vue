<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { DIFFICULTY_KEYS, DIFFICULTY_TONES } from '@/Components/Lessons/stepMeta'
import { UiBadge, UiCard, UiProgressRing } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { LessonCard } from '@/types/lessons'

/**
 * One lesson in the library: the organ's thumbnail, the title, difficulty and
 * length badges, and a progress ring.
 *
 * The status line is computed here rather than assembled in the template:
 * "Not started" / "23% through" / "Completed" is three branches, and a
 * template is for display (docs/engineering.md §4). `compact` drops the
 * description, for the "up next" suggestion on the completion dialog.
 */
const props = withDefaults(defineProps<{ lesson: LessonCard; compact?: boolean }>(), {
  compact: false,
})

const { t, n } = useI18n()

const isComplete = computed(() => props.lesson.progress?.status === 'completed')

const percent = computed(() =>
  isComplete.value ? 100 : (props.lesson.progress?.progressPercent ?? 0),
)

const status = computed(() => {
  const progress = props.lesson.progress

  if (progress === null) return t('lessons.card.not_started')
  if (progress.status === 'completed') return t('lessons.card.completed')

  return t('lessons.card.percent_through', { percent: progress.progressPercent })
})
</script>

<template>
  <UiCard :href="`/lessons/${lesson.slug}`" padding="none" class="group h-full overflow-hidden">
    <div class="flex h-full gap-4 p-4 sm:p-5">
      <div
        class="relative flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-tile bg-[var(--color-surface-sunk)] sm:size-20"
        aria-hidden="true"
      >
        <img
          v-if="lesson.organ?.thumbnailUrl"
          :src="lesson.organ.thumbnailUrl"
          alt=""
          loading="lazy"
          decoding="async"
          class="size-full object-contain p-1 transition-transform duration-[var(--duration-slow)] ease-[var(--ease-atelier)] group-hover:scale-105 motion-reduce:transform-none"
        />
        <span
          v-else
          class="size-6 rounded-full"
          :style="{ backgroundColor: lesson.organ?.accentColor ?? 'var(--color-accent)' }"
        />
      </div>

      <div class="flex min-w-0 flex-1 flex-col">
        <p v-if="lesson.organ" class="text-[0.75rem] font-medium text-[var(--color-ink-soft)]">
          {{ lesson.organ.name }}
        </p>
        <h3 class="mt-0.5 font-display text-[1.125rem] leading-snug font-semibold">
          {{ lesson.title }}
        </h3>

        <p
          v-if="!compact"
          class="mt-1.5 line-clamp-2 text-[0.8125rem] leading-relaxed text-[var(--color-ink-soft)]"
        >
          {{ lesson.description ?? lesson.objective }}
        </p>

        <div class="mt-auto flex flex-wrap items-center gap-1.5 pt-3">
          <UiBadge :tone="DIFFICULTY_TONES[lesson.difficulty]" size="sm">
            {{ t(DIFFICULTY_KEYS[lesson.difficulty]) }}
          </UiBadge>
          <UiBadge icon="clock" size="sm">{{
            t('lessons.meta.minutes', { count: lesson.estimatedMinutes })
          }}</UiBadge>
          <UiBadge size="sm">{{ t('lessons.meta.steps', { count: lesson.stepCount }) }}</UiBadge>
        </div>
      </div>

      <div class="flex shrink-0 flex-col items-center gap-1">
        <UiProgressRing
          :value="percent"
          :size="44"
          :stroke="4"
          :tone="isComplete ? 'success' : 'accent'"
          :show-value="false"
          :label="t('lessons.card.progress_label', { title: lesson.title, status })"
        >
          <Icon v-if="isComplete" name="check" class="size-4 text-[var(--color-success-ink)]" />
          <span v-else class="text-[0.6875rem] font-semibold tabular-nums text-[var(--color-ink)]">
            {{ n(percent / 100, { style: 'percent' }) }}
          </span>
        </UiProgressRing>
        <span
          class="hidden text-[0.6875rem] whitespace-nowrap text-[var(--color-ink-muted)] sm:block"
          aria-hidden="true"
        >
          {{ status }}
        </span>
      </div>
    </div>
  </UiCard>
</template>
