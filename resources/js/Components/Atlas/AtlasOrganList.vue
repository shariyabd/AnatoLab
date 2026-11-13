<script setup lang="ts">
import { computed } from 'vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { UiBadge, UiButton, UiInput } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AtlasOrgan } from '@/types/atlas'

/**
 * Every organ in the atlas, each with an eye toggle, and a search box above
 * them. Selecting a row selects and flies to the organ (switching on its layer
 * if that is off); hovering or focusing it lights the organ in the canvas, so
 * the list and the body read as one thing.
 *
 * Search matches the organ's name as shown (Bangla or English) and its slug,
 * so a student on the Bangla page who types "heart" still finds হৃৎপিণ্ড.
 */
const props = withDefaults(
  defineProps<{
    organs: readonly AtlasOrgan[]
    selectedSlug: string | null
    hiddenSlugs: readonly string[]
    failedSlugs: readonly string[]
    /** Organs of other systems while one is isolated. */
    fadedSlugs: readonly string[]
    /** Draw the search field here (the desktop page draws its own above the tabs). */
    searchable?: boolean
  }>(),
  { searchable: true },
)

const query = defineModel<string>('query', { default: '' })

const emit = defineEmits<{
  select: [slug: string]
  hover: [slug: string | null]
  'set-visible': [slug: string, visible: boolean]
}>()

const { t } = useI18n()

const normalisedQuery = computed(() => normalise(query.value))

const matches = computed<readonly AtlasOrgan[]>(() => {
  const needle = normalisedQuery.value
  if (needle === '') return props.organs
  return props.organs.filter(
    (organ) =>
      normalise(organ.name).includes(needle) ||
      normalise(organ.slug.replace(/-/g, ' ')).includes(needle),
  )
})

function normalise(value: string): string {
  return value.normalize('NFC').toLocaleLowerCase().replace(/\s+/g, ' ').trim()
}
</script>

<template>
  <section aria-labelledby="atlas-organs-heading" data-testid="atlas-organs">
    <SectionLabel id="atlas-organs-heading" tag="h2">{{ t('atlas.organs.heading') }}</SectionLabel>

    <div v-if="searchable" class="mt-3">
      <UiInput
        v-model="query"
        type="search"
        icon="search"
        :placeholder="t('atlas.organs.search_placeholder')"
        :aria-label="t('atlas.organs.search_label')"
        autocomplete="off"
        spellcheck="false"
        data-testid="atlas-search"
      />
    </div>

    <p
      v-if="normalisedQuery !== '' && matches.length > 0"
      class="mt-2 px-2 text-[0.75rem] text-[var(--color-ink-muted)]"
      role="status"
    >
      {{ t('atlas.organs.match_count', { count: matches.length }) }}
    </p>
    <p
      v-else-if="normalisedQuery !== ''"
      class="mt-3 rounded-tile bg-[var(--color-surface-sunk)] px-3 py-2 text-ui text-[var(--color-ink-soft)]"
      role="status"
      data-testid="atlas-search-empty"
    >
      {{ t('atlas.organs.no_match', { query: query.trim() }) }}
    </p>

    <ul class="mt-3 space-y-1">
      <li
        v-for="organ in matches"
        :key="organ.slug"
        class="flex items-center gap-1 rounded-tile transition-colors duration-[var(--duration-quick)]"
        :class="[
          selectedSlug === organ.slug
            ? 'bg-[var(--color-accent-soft)]'
            : 'hover:bg-[var(--color-surface-sunk)]',
          { 'opacity-55': fadedSlugs.includes(organ.slug) },
        ]"
        :data-testid="`atlas-organ-${organ.slug}`"
      >
        <button
          type="button"
          class="flex min-w-0 flex-1 cursor-pointer items-center gap-2.5 rounded-tile px-2 py-1.5 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)] disabled:cursor-not-allowed"
          :aria-current="selectedSlug === organ.slug ? 'true' : undefined"
          :disabled="hiddenSlugs.includes(organ.slug) || failedSlugs.includes(organ.slug)"
          data-testid="atlas-organ-select"
          @click="emit('select', organ.slug)"
          @mouseenter="emit('hover', organ.slug)"
          @mouseleave="emit('hover', null)"
          @focus="emit('hover', organ.slug)"
          @blur="emit('hover', null)"
        >
          <span
            class="size-2 shrink-0 rounded-full"
            :style="{ backgroundColor: organ.system.color }"
            aria-hidden="true"
          />
          <span
            class="min-w-0 flex-1 truncate text-ui"
            :class="
              hiddenSlugs.includes(organ.slug)
                ? 'text-[var(--color-ink-muted)] line-through decoration-[var(--color-hairline-strong)]'
                : 'text-[var(--color-ink)]'
            "
          >
            {{ organ.name }}
          </span>
          <UiBadge v-if="failedSlugs.includes(organ.slug)" tone="warning" size="sm">
            {{ t('atlas.organs.unavailable') }}
          </UiBadge>
          <UiBadge v-else-if="!organ.published" tone="neutral" size="sm">
            {{ t('atlas.organs.coming_soon') }}
          </UiBadge>
        </button>
        <UiButton
          v-if="!failedSlugs.includes(organ.slug)"
          size="sm"
          variant="ghost"
          :icon="hiddenSlugs.includes(organ.slug) ? 'eye-off' : 'eye'"
          :aria-label="
            hiddenSlugs.includes(organ.slug)
              ? t('atlas.organs.show', { name: organ.name })
              : t('atlas.organs.hide', { name: organ.name })
          "
          :aria-pressed="hiddenSlugs.includes(organ.slug) ? 'false' : 'true'"
          data-testid="atlas-organ-visibility"
          @click="emit('set-visible', organ.slug, hiddenSlugs.includes(organ.slug))"
        />
      </li>
    </ul>
  </section>
</template>
