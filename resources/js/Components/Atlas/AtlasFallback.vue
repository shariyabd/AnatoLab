<script setup lang="ts">
import { computed } from 'vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { UiBadge, UiCard, UiEmptyState } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AtlasOrgan, AtlasSystem } from '@/types/atlas'

/**
 * What the atlas becomes when this device cannot draw 3D: the same organs,
 * grouped by system, each linking to its organ page (which has its own
 * text-first path). Not an apology screen — everything the atlas indexes is
 * still one click away. An organ not yet in the library is listed, unlinked,
 * with a "coming soon" badge.
 *
 * `detail` is the library's English diagnostic; it is shown only in English.
 */
const props = defineProps<{
  organs: readonly AtlasOrgan[]
  systems: readonly AtlasSystem[]
  detail?: string | null
}>()

const { t, locale } = useI18n()

const description = computed(() =>
  locale.value === 'en' && props.detail ? props.detail : t('atlas.fallback.description'),
)

const groups = computed(() =>
  props.systems
    .map((system) => ({
      system,
      organs: props.organs.filter((organ) => organ.system.slug === system.slug),
    }))
    .filter((group) => group.organs.length > 0),
)
</script>

<template>
  <section
    class="rounded-card bg-[var(--color-surface)] p-5 shadow-card sm:p-8"
    data-testid="atlas-fallback"
  >
    <UiEmptyState
      compact
      icon="cube"
      :title="t('atlas.fallback.title')"
      :description="description"
    />

    <div class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
      <div v-for="group in groups" :key="group.system.slug">
        <SectionLabel tag="h2" :dot-color="group.system.color">{{
          group.system.name
        }}</SectionLabel>
        <ul class="mt-3 space-y-2">
          <li v-for="organ in group.organs" :key="organ.slug">
            <UiCard
              :href="organ.published ? `/explore/${organ.slug}` : undefined"
              padding="sm"
              :interactive="organ.published"
            >
              <div class="flex items-center gap-3">
                <img
                  v-if="organ.thumbnailUrl"
                  :src="organ.thumbnailUrl"
                  alt=""
                  class="size-12 shrink-0 rounded-full bg-[var(--color-surface-sunk)] object-contain"
                  loading="lazy"
                  decoding="async"
                />
                <span
                  v-else
                  class="size-12 shrink-0 rounded-full"
                  :style="{ backgroundColor: organ.accentColor }"
                  aria-hidden="true"
                />
                <span class="min-w-0">
                  <span
                    class="block font-display text-[1.0625rem] font-semibold text-[var(--color-ink)]"
                  >
                    {{ organ.name }}
                  </span>
                  <span
                    v-if="organ.tagline"
                    class="block truncate text-ui text-[var(--color-ink-soft)]"
                  >
                    {{ organ.tagline }}
                  </span>
                  <UiBadge v-if="!organ.published" class="mt-1" tone="neutral" size="sm">
                    {{ t('atlas.organs.coming_soon') }}
                  </UiBadge>
                </span>
              </div>
            </UiCard>
          </li>
        </ul>
      </div>
    </div>
  </section>
</template>
