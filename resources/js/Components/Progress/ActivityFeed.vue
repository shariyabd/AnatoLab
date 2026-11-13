<script setup lang="ts">
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import type { ActivityEntryDto, LearningEventType } from '@/types/progress'

/**
 * The last few things the student did (PRD §18).
 *
 * Every label arrives finished from the server. A template that assembled its
 * own sentence would need the event payload, and the payload records the
 * outcome of graded answers (App\Services\Progress\ProgressService). Templates
 * display; they do not query and they do not derive (invariant 8).
 */
defineProps<{ entries: readonly ActivityEntryDto[] }>()

const { t, d } = useI18n()

const ICONS: Partial<Record<LearningEventType, string>> = {
  organ_viewed: 'cube',
  structure_selected: 'crosshair',
  structure_isolated: 'focus',
  layer_changed: 'layers',
  lesson_started: 'book-open',
  lesson_completed: 'book',
  question_answered: 'check-circle',
  hint_requested: 'lightbulb',
  mission_started: 'route',
  mission_completed: 'flag',
  ai_question_asked: 'message',
  simulation_started: 'activity',
  simulation_completed: 'activity',
  flashcard_reviewed: 'cards',
}

function when(iso: string): string {
  return d(iso, {
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
  })
}
</script>

<template>
  <ol v-if="entries.length > 0" class="space-y-3">
    <li
      v-for="(entry, index) in entries"
      :key="`${entry.type}-${entry.occurredAt}-${index}`"
      class="flex items-start gap-3 text-[0.875rem]"
    >
      <span
        class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full bg-[var(--color-surface-sunk)] text-[var(--color-ink-soft)]"
        aria-hidden="true"
      >
        <Icon :name="ICONS[entry.type] ?? 'activity'" class="size-3.5" />
      </span>
      <span class="min-w-0 flex-1">
        <span class="block">{{ entry.label }}</span>
        <time :datetime="entry.occurredAt" class="text-[0.75rem] text-[var(--color-ink-muted)]">
          {{ when(entry.occurredAt) }}
        </time>
      </span>
    </li>
  </ol>

  <p v-else class="text-[0.875rem] text-[var(--color-ink-muted)]">
    {{ t('progress.activity_feed.empty') }}
  </p>
</template>
