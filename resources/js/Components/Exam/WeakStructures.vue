<script setup lang="ts">
import { UiButton } from '@/Components/Ui'
import type { FlashcardState } from '@/composables/useExamResult'
import { useI18n } from '@/i18n'
import type { WeakStructure } from '@/types/exams'

/**
 * The structures missed most, each with a way to act on it: queue it for
 * spaced repetition, or open it in Explore. "Add to flashcards" is hidden
 * outright when that endpoint is unavailable (useExamResult).
 */
defineProps<{
  structures: readonly WeakStructure[]
  flashcardsAvailable: boolean
  flashcards: Readonly<Record<string, FlashcardState>>
}>()

const emit = defineEmits<{ add: [structureId: string] }>()

const { t } = useI18n()

const LABELS: Record<FlashcardState, string> = {
  idle: 'exams.weak.add',
  saving: 'exams.weak.adding',
  added: 'exams.weak.added',
  error: 'exams.weak.retry',
}
</script>

<template>
  <!-- Sized by its container, not the viewport: in the result's narrow aside
       the actions sit under the name rather than squeezing it. -->
  <ul
    class="@container divide-y divide-[var(--color-hairline)]"
    role="list"
    :aria-label="t('exams.weak.label')"
  >
    <li
      v-for="structure in structures"
      :key="structure.id"
      class="flex flex-col gap-2.5 py-3.5 first:pt-0 last:pb-0 @md:flex-row @md:items-center @md:gap-3"
    >
      <div class="min-w-0 flex-1">
        <p class="font-medium">{{ structure.name }}</p>
        <p class="text-[0.8125rem] text-[var(--color-ink-soft)]">
          {{ t('exams.weak.missed', { count: structure.missed }) }}
        </p>
      </div>
      <div class="flex flex-wrap gap-2">
        <UiButton
          v-if="flashcardsAvailable"
          size="sm"
          :variant="flashcards[structure.id] === 'added' ? 'soft' : 'secondary'"
          :icon="flashcards[structure.id] === 'added' ? 'check' : 'cards'"
          :loading="flashcards[structure.id] === 'saving'"
          :disabled="flashcards[structure.id] === 'added'"
          @click="emit('add', structure.id)"
        >
          {{ t(LABELS[flashcards[structure.id] ?? 'idle']) }}
          <span class="sr-only">: {{ structure.name }}</span>
        </UiButton>
        <UiButton
          size="sm"
          variant="ghost"
          icon="compass"
          :href="`/explore/${structure.organSlug}?structure=${encodeURIComponent(structure.id)}`"
        >
          {{ t('exams.weak.explore') }}<span class="sr-only"> {{ structure.name }}</span>
        </UiButton>
      </div>
    </li>
  </ul>
</template>
