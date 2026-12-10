<script setup lang="ts">
import { ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { estimateMinutes, useTour } from '@/composables/useTour'
import { useI18n } from '@/i18n'
import type { TourSummary } from '@/types/tours'

/**
 * "Take the 5-minute tour" on Explore's overview (handover 31). Asks for the
 * organ's published tours and renders nothing when there are none, or when
 * the request fails. A plain link: nothing starts until the student follows it.
 */
const props = defineProps<{ organSlug: string | null }>()

const { t } = useI18n()
const tours = useTour()
const tour = ref<TourSummary | null>(null)
const minutes = ref(0)

watch(
  () => props.organSlug,
  async (slug) => {
    tour.value = null
    if (slug === null) return

    const found = (await tours.list(slug))[0] ?? null
    if (props.organSlug !== slug) return

    tour.value = found
    minutes.value = found === null ? 0 : estimateMinutes(found.estimatedSeconds)
  },
  { immediate: true },
)
</script>

<template>
  <Link
    v-if="tour"
    :href="`/tours/${tour.slug}`"
    class="mt-4 flex min-h-11 items-center gap-2 rounded-tile border border-[var(--color-hairline)] px-4 py-2.5 text-[0.875rem] font-medium text-[var(--color-ink)] hover:bg-[var(--color-surface-sunk)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)]"
    :aria-label="t('tours.entry.label', { title: tour.title })"
    data-tour-entry
  >
    <Icon name="compass" class="size-4 shrink-0 text-[var(--color-accent-ink)]" />
    <span>{{ t('tours.entry.take', { minutes }) }}</span>
  </Link>
</template>
