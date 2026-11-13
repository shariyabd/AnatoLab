<script setup lang="ts">
import { computed } from 'vue'
import { UiButton, UiCard } from '@/Components/Ui'
import Icon from '@/Components/Atelier/Icon.vue'
import { flashcardText } from '@/Components/Flashcards/format'
import { useI18n } from '@/i18n'
import type { DeckStatsDto } from '@/types/progress'

/** The deck at a glance, with the way into a review session. */
const props = defineProps<{ stats: DeckStatsDto }>()

const i18n = useI18n()
const { t } = i18n
const text = flashcardText(i18n)

const next = computed(() =>
  props.stats.nextDueAt === null ? null : text.due(props.stats.nextDueAt),
)
</script>

<template>
  <UiCard :tone="stats.due > 0 ? 'accent' : 'surface'">
    <div class="flex items-start gap-4">
      <span
        class="flex size-11 shrink-0 items-center justify-center rounded-tile bg-[var(--color-surface)] text-[var(--color-accent-ink)] shadow-card"
        aria-hidden="true"
      >
        <Icon name="cards" class="size-5" />
      </span>
      <div class="min-w-0 flex-1">
        <p class="text-label uppercase text-[var(--color-ink-soft)]">
          {{ t('progress.flashcards.eyebrow') }}
        </p>
        <h3 class="mt-1 font-display text-[1.375rem] leading-tight font-semibold">
          <template v-if="stats.due > 0">{{
            t('progress.flashcards.due_now', { count: stats.due })
          }}</template>
          <template v-else-if="stats.total > 0">{{ t('progress.flashcards.caught_up') }}</template>
          <template v-else>{{ t('progress.flashcards.start_deck') }}</template>
        </h3>
        <p class="mt-1 text-[0.875rem] text-[var(--color-ink-soft)]">
          <template v-if="stats.total === 0">
            {{ t('progress.flashcards.empty_body') }}
          </template>
          <template v-else>
            {{
              t('progress.flashcards.deck_line', {
                total: stats.total,
                today: stats.reviewedToday,
              })
            }}
            <template v-if="stats.due === 0 && next">
              {{ t('progress.flashcards.next', { when: next }) }}
            </template>
          </template>
        </p>
      </div>
    </div>
    <UiButton
      class="mt-4"
      block
      :variant="stats.due > 0 ? 'primary' : 'secondary'"
      href="/review"
      icon-right="arrow-right"
    >
      {{
        stats.due > 0
          ? t('progress.flashcards.start_review')
          : stats.total > 0
            ? t('progress.flashcards.open_review')
            : t('progress.flashcards.build_deck')
      }}
    </UiButton>
  </UiCard>
</template>
