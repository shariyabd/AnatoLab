<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { UiBadge, UiCard, UiEmptyState, UiPageHeader } from '@/Components/Ui'
import { estimateMinutes } from '@/composables/useTour'
import { useI18n } from '@/i18n'
import type { TourSummary } from '@/types/tours'

/**
 * The guided-tour list (handover 31). Each card's time covers only the stops
 * this student will see.
 */
defineProps<{ tours: TourSummary[] }>()

const { t } = useI18n()
</script>

<template>
  <Head :title="t('tours.head_title')" />

  <div>
    <UiPageHeader
      :eyebrow="t('tours.index.eyebrow')"
      :title="t('tours.index.title')"
      :lead="t('tours.index.lead')"
    />

    <ul v-if="tours.length > 0" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      <li v-for="tour in tours" :key="tour.slug" :data-tour-card="tour.slug">
        <UiCard :href="`/tours/${tour.slug}`" padding="none" class="h-full">
          <div class="flex h-full flex-col p-5">
            <h2 class="font-display text-[1.1875rem] leading-snug font-semibold">
              {{ tour.title }}
            </h2>
            <p
              v-if="tour.summary"
              class="mt-2 line-clamp-3 text-[0.8125rem] leading-relaxed text-[var(--color-ink-soft)]"
            >
              {{ tour.summary }}
            </p>
            <div class="mt-auto flex flex-wrap gap-1.5 pt-4">
              <UiBadge tone="accent" size="sm" icon="clock">{{
                t('tours.index.minutes', { count: estimateMinutes(tour.estimatedSeconds) })
              }}</UiBadge>
              <UiBadge size="sm" icon="compass">{{
                t('tours.index.stops', { count: tour.stopCount })
              }}</UiBadge>
            </div>
          </div>
        </UiCard>
      </li>
    </ul>

    <UiEmptyState
      v-else
      icon="compass"
      :title="t('tours.index.empty_title')"
      :description="t('tours.index.empty_body')"
    />
  </div>
</template>
