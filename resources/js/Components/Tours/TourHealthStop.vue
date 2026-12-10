<script setup lang="ts">
import { UiButton } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { TourHealthStatement } from '@/types/tours'

/**
 * The health-concepts stop (handover 31). Shows only what the server sent —
 * statements a human approved — each with its source, and the educational
 * disclaimer. It never shows placeholder or fallback health text: with no
 * statements the stop is unavailable and never mounted.
 */
defineProps<{ title: string; statements: readonly TourHealthStatement[] }>()

const emit = defineEmits<{ continue: [] }>()

const { t } = useI18n()
</script>

<template>
  <section class="space-y-4" data-tour-health>
    <h2 class="font-display text-[1.25rem] font-semibold">{{ title }}</h2>
    <ul class="space-y-3">
      <li
        v-for="statement in statements"
        :key="statement.id"
        class="rounded-tile border border-[var(--color-hairline)] p-3"
        data-tour-statement
      >
        <p class="text-[0.9375rem] leading-relaxed text-[var(--color-ink)]">{{ statement.body }}</p>
        <a
          :href="statement.source.url"
          target="_blank"
          rel="noopener noreferrer"
          class="mt-2 inline-block text-[0.75rem] text-[var(--color-accent-ink)] underline underline-offset-2"
          data-tour-source
        >
          {{
            t('tours.health.source', {
              publisher: statement.source.publisher,
              title: statement.source.title,
            })
          }}
        </a>
      </li>
    </ul>
    <p class="text-[0.75rem] text-[var(--color-ink-muted)]" data-tour-disclaimer>
      {{ t('tours.health.disclaimer') }}
    </p>
    <UiButton icon-right="arrow-right" data-tour-health-continue @click="emit('continue')">
      {{ t('tours.show.continue') }}
    </UiButton>
  </section>
</template>
