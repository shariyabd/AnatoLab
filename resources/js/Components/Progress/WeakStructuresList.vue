<script setup lang="ts">
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { UiButton } from '@/Components/Ui'
import { addCard, errorText } from '@/Components/Flashcards/api'
import { useI18n } from '@/i18n'
import { useSound } from '@/composables/useSound'
import type { WeakStructureDto } from '@/types/progress'

/**
 * The structures dragging mastery down, each with three ways to fix it:
 * drill it as a flashcard, look at it on the model, or ask the tutor.
 *
 * "Review" adds the structure to the deck (idempotent server-side) and opens
 * the review session.
 */
defineProps<{ structures: readonly WeakStructureDto[] }>()

const { play } = useSound()
const { t } = useI18n()
const pending = ref<string | null>(null)
const error = ref<string | null>(null)

async function review(structure: WeakStructureDto): Promise<void> {
  if (pending.value !== null) return

  pending.value = structure.id
  error.value = null

  try {
    await addCard(structure.id)
    play('open')
    router.visit('/review')
  } catch (caught) {
    error.value = errorText(caught, t, 'progress.weak.add_failed')
  } finally {
    pending.value = null
  }
}
</script>

<template>
  <div>
    <ul class="divide-y divide-[var(--color-hairline)]">
      <li
        v-for="structure in structures"
        :key="structure.id"
        class="flex flex-col gap-3 py-3.5 first:pt-0 last:pb-0 sm:flex-row sm:items-center"
      >
        <div class="min-w-0 flex-1">
          <p class="font-semibold break-words">{{ structure.name }}</p>
          <p class="text-[0.8125rem] text-[var(--color-ink-soft)]">
            {{
              t('progress.weak.detail', {
                organ: structure.organName,
                correct: structure.correctAttempts,
                attempts: structure.attempts,
              })
            }}
          </p>
          <div
            class="mt-1.5 h-1.5 w-full max-w-[12rem] overflow-hidden rounded-full bg-[var(--color-surface-sunk)]"
            role="progressbar"
            :aria-label="t('progress.weak.aria', { name: structure.name })"
            :aria-valuenow="Math.round(structure.score)"
            aria-valuemin="0"
            aria-valuemax="100"
          >
            <div
              class="h-full rounded-full bg-[var(--color-warning-ink)]"
              :style="{ width: `${Math.max(4, Math.round(structure.score))}%` }"
            />
          </div>
        </div>

        <div class="flex shrink-0 flex-wrap gap-1.5">
          <UiButton
            size="sm"
            variant="soft"
            icon="cards"
            :loading="pending === structure.id"
            :disabled="pending !== null && pending !== structure.id"
            @click="review(structure)"
          >
            {{ t('progress.weak.review') }}
          </UiButton>
          <UiButton size="sm" variant="secondary" icon="cube" :href="structure.exploreHref">
            {{ t('progress.weak.explore') }}
          </UiButton>
          <UiButton size="sm" variant="ghost" icon="message" :href="structure.tutorHref">
            {{ t('progress.weak.ask_tutor') }}
          </UiButton>
        </div>
      </li>
    </ul>

    <p v-if="error" class="mt-3 text-[0.8125rem] text-[var(--color-danger-ink)]" role="alert">
      {{ error }}
    </p>
  </div>
</template>
