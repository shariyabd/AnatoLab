<script setup lang="ts">
import { computed, ref, useId } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { UiEmptyState } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { ExploreOrganCard, UpcomingOrganCard } from '@/types/explore'

/**
 * The organ picker — handover 05, restyled by handover 15 Phase 2.
 *
 * Hovering or focusing a row warms that organ's GLB through the viewer's
 * `prefetchOrgan`, so the model is usually already decoded by the time the
 * student commits to the click. That is why `ExploreOrganResource` carries a
 * `modelUrl` the row never displays, and it is the one behaviour a restyle
 * must not drop.
 *
 * Prefetch fires on `focusin` as well as `pointerenter`: a keyboard user
 * arrives at the row the same way, and there is no reason for them to wait
 * longer for the model.
 *
 * Handover 19 puts all forty-four organs here, so the library gains a search
 * box and a body-system filter. Search matches the organ's name in the page's
 * language, its Latin name, its slug (so an English word still finds an organ
 * in Bangla) and its system's name. Names wrap rather than truncate: a Bangla
 * name is often longer than its English one and must never be cut off.
 */
const props = withDefaults(
  defineProps<{
    organs: readonly ExploreOrganCard[]
    upcoming?: readonly UpcomingOrganCard[]
    currentSlug: string | null
  }>(),
  { upcoming: () => [] },
)

defineEmits<{
  (event: 'select', organ: ExploreOrganCard): void
  (event: 'prefetch', organ: ExploreOrganCard): void
}>()

/**
 * Below this, a flat list reads better and grouping is noise — nine organs
 * under seven headings is mostly headings. Above it the list stops being
 * scannable without them (handover 15 Phase 2).
 *
 * Counted over both lists, not just the published one. Handover 16 seeds the
 * full taxonomy, so the panel is past this threshold long before the models
 * are — and nine published organs scattered through eleven headings is exactly
 * the case the headings exist for.
 */
const GROUPING_THRESHOLD = 12

const { t, n } = useI18n()

const searchId = `organ-search-${useId()}`
const query = ref('')
const system = ref<string>('')

/** Lower-cased, trimmed, Unicode-normalised: Bangla input methods differ in composition. */
function normalise(text: string): string {
  return text.normalize('NFC').toLowerCase().trim()
}

/** Every body system a published organ belongs to, in API order, for the filter. */
const systems = computed(() => {
  const seen = new Map<string, string>()
  for (const organ of props.organs) {
    if (organ.bodySystem !== undefined && !seen.has(organ.bodySystem.slug)) {
      seen.set(organ.bodySystem.slug, organ.bodySystem.name)
    }
  }
  return [...seen.entries()].map(([slug, name]) => ({ slug, name }))
})

const filtering = computed(() => normalise(query.value) !== '' || system.value !== '')

function matches(organ: ExploreOrganCard): boolean {
  if (system.value !== '' && organ.bodySystem?.slug !== system.value) return false

  const needle = normalise(query.value)
  if (needle === '') return true

  return [
    organ.name,
    organ.scientificName ?? '',
    organ.slug.replace(/-/g, ' '),
    organ.bodySystem?.name ?? '',
  ]
    .map(normalise)
    .some((haystack) => haystack.includes(needle))
}

const visibleOrgans = computed(() => props.organs.filter(matches))

function clearSearch(): void {
  query.value = ''
  system.value = ''
}

const totalCount = computed(() => props.organs.length + props.upcoming.length)

const grouped = computed(() => totalCount.value > GROUPING_THRESHOLD)

interface OrganGroup<T> {
  readonly key: string
  readonly name: string
  readonly organs: readonly T[]
}

/**
 * Insertion-ordered, so the groups follow whatever order the API sent the
 * organs in. Re-sorting here would silently override a decision that belongs
 * to `AnatomyService::listPublishedOrgans`.
 */
function groupBySystem<T extends ExploreOrganCard | UpcomingOrganCard>(
  list: readonly T[],
): OrganGroup<T>[] {
  const byKey = new Map<string, OrganGroup<T>>()

  for (const organ of list) {
    const key = organ.bodySystem?.slug ?? 'unfiled'
    const existing = byKey.get(key) ?? {
      key,
      name: organ.bodySystem?.name ?? t('explore.library.other'),
      organs: [],
    }

    byKey.set(key, { ...existing, organs: [...existing.organs, organ] })
  }

  return [...byKey.values()]
}

/**
 * What a student can open comes first, grouped by system; the taxonomy the
 * roadmap seeded (handover 16) follows as one collapsed "Coming soon" section.
 * Interleaving the two put Heart below the fold behind a run of inert rows —
 * the published organs are the reason the panel exists.
 */
const groups = computed(() => groupBySystem(visibleOrgans.value))

const upcomingGroups = computed(() => groupBySystem(props.upcoming))

/** Collapsed by default: coverage is context, not the thing to pick from. */
const upcomingOpen = ref(false)

/** Every system represented, published or not — the footer's coverage line. */
const systemKeys = computed(
  () =>
    new Set([...groupBySystem(props.organs), ...upcomingGroups.value].map((group) => group.key)),
)

const systemCount = computed(() => systemKeys.value.size)

/**
 * Thumbnails that fail to load.
 *
 * The resource sends null for a render that does not exist on disk (handover
 * 18, C1), so this is only the network's failure: the tile keeps its space and
 * falls back to the organ's accent swatch rather than collapsing or showing a
 * broken-image glyph. This is view state, not data.
 */
const broken = ref(new Set<string>())

function onThumbnailError(id: string): void {
  broken.value = new Set(broken.value).add(id)
}
</script>

<template>
  <section
    class="rounded-card bg-[var(--color-surface)] shadow-card"
    aria-labelledby="organ-library-heading"
  >
    <header class="flex items-center justify-between gap-2 px-4 pb-2 pt-4">
      <SectionLabel tag="h2" id="organ-library-heading">
        {{ t('explore.library.heading') }}
      </SectionLabel>
      <span class="text-xs text-[var(--color-ink-muted)] lg:hidden">
        {{ t('explore.library.organ_count', { count: organs.length }) }}
      </span>
    </header>

    <UiEmptyState
      v-if="totalCount === 0"
      compact
      icon="cube"
      :title="t('explore.library.empty_title')"
      :description="t('explore.library.empty_description')"
    />

    <!--
      Search and filter. Only worth the space once the library is long; nine
      organs are faster to scan than to search.
    -->
    <div
      v-if="organs.length > GROUPING_THRESHOLD"
      class="flex gap-2 px-3 pb-2 max-lg:flex-row lg:flex-col"
      role="search"
    >
      <div class="relative min-w-0 flex-1">
        <label :for="searchId" class="sr-only">{{ t('explore.library.search_label') }}</label>
        <Icon
          name="search"
          class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-[var(--color-ink-muted)]"
        />
        <input
          :id="searchId"
          v-model="query"
          type="search"
          autocomplete="off"
          :placeholder="t('explore.library.search_placeholder')"
          class="h-10 w-full rounded-full border border-[var(--color-hairline-strong)] bg-[var(--color-surface)] pr-9 pl-9 text-ui text-[var(--color-ink)] placeholder:text-[var(--color-ink-muted)] focus-visible:border-[var(--color-accent)] focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-[var(--color-accent-strong)] [&::-webkit-search-cancel-button]:hidden"
          data-organ-search
        />
        <button
          v-if="query !== ''"
          type="button"
          class="absolute top-1/2 right-1.5 flex size-7 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full text-[var(--color-ink-muted)] hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)]"
          :aria-label="t('explore.library.clear_search')"
          @click="query = ''"
        >
          <Icon name="close" class="size-3.5" />
        </button>
      </div>

      <div class="relative max-lg:w-[42%] max-lg:shrink-0">
        <select
          v-model="system"
          class="h-10 w-full cursor-pointer appearance-none truncate rounded-full border border-[var(--color-hairline-strong)] bg-[var(--color-surface)] pr-8 pl-3.5 text-ui text-[var(--color-ink)] focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-[var(--color-accent-strong)]"
          :aria-label="t('explore.library.filter_label')"
          data-system-filter
        >
          <option value="">{{ t('explore.library.all_systems') }}</option>
          <option v-for="option in systems" :key="option.slug" :value="option.slug">
            {{ option.name }}
          </option>
        </select>
        <Icon
          name="chevron-down"
          class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-[var(--color-ink-muted)]"
        />
      </div>
    </div>

    <p v-if="filtering" class="px-4 pb-1 text-xs text-[var(--color-ink-muted)]" role="status">
      {{ t('explore.library.results', { count: visibleOrgans.length }) }}
    </p>

    <div
      v-if="filtering && visibleOrgans.length === 0"
      class="px-4 pt-2 pb-4 text-ui text-[var(--color-ink-soft)]"
      data-no-match
    >
      <p>{{ t('explore.library.no_match', { query: query.trim() }) }}</p>
      <p class="mt-1 text-xs text-[var(--color-ink-muted)]">
        {{ t('explore.library.no_match_hint') }}
      </p>
      <button
        type="button"
        class="mt-2 cursor-pointer text-ui font-medium text-[var(--color-accent-ink)] underline underline-offset-2"
        @click="clearSearch"
      >
        {{ t('explore.library.clear_search') }}
      </button>
    </div>

    <!--
      Below lg the library is a horizontal thumbnail strip under the viewer,
      so the model stays the first thing on a phone (handover 18). At lg it is
      the bounded, scrolling column: the panel scrolls, the page does not, and
      at sixty organs the sticky headings say where you are (handover 15
      Phase 7). One list in both layouts, never two copies of it.
    -->
    <div
      v-else
      data-organ-scroller
      class="px-2 pb-2 max-lg:flex max-lg:snap-x max-lg:gap-2 max-lg:overflow-x-auto max-lg:pb-3 lg:max-h-[min(30rem,calc(100vh-20rem))] lg:overflow-y-auto"
    >
      <template v-for="group in groups" :key="group.key">
        <h3
          v-if="grouped"
          class="sticky top-0 z-10 bg-[var(--color-surface)] px-2 py-2 text-label uppercase text-[var(--color-ink-soft)] max-lg:hidden"
        >
          {{ group.name }}
        </h3>

        <ul
          :aria-label="grouped ? group.name : t('explore.library.organs_label')"
          class="space-y-0.5 max-lg:flex max-lg:shrink-0 max-lg:gap-2 max-lg:space-y-0"
        >
          <li v-for="organ in group.organs" :key="organ.id" class="max-lg:snap-start">
            <button
              type="button"
              class="flex cursor-pointer items-center gap-3 rounded-tile border p-2 text-left transition-[background-color,border-color] duration-[var(--duration-quick)] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[var(--color-accent-strong)] max-lg:w-[6.75rem] max-lg:flex-col max-lg:gap-1.5 max-lg:text-center lg:w-full"
              :class="
                currentSlug === organ.slug
                  ? 'border-[color-mix(in_srgb,var(--color-accent)_45%,transparent)] bg-[var(--color-accent-soft)]'
                  : 'border-transparent hover:bg-[var(--color-paper)]'
              "
              :aria-current="currentSlug === organ.slug ? 'true' : undefined"
              @click="$emit('select', organ)"
              @pointerenter="$emit('prefetch', organ)"
              @focusin="$emit('prefetch', organ)"
            >
              <span
                class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-full max-lg:size-14"
                :class="
                  currentSlug === organ.slug
                    ? 'bg-[var(--color-surface)]'
                    : 'bg-[var(--color-surface-sunk)]'
                "
              >
                <img
                  v-if="organ.thumbnailUrl && !broken.has(organ.id)"
                  :src="organ.thumbnailUrl"
                  alt=""
                  class="size-full object-contain p-0.5"
                  loading="lazy"
                  decoding="async"
                  @error="onThumbnailError(organ.id)"
                />
                <span
                  v-else
                  class="size-7 rounded-full"
                  :style="{ backgroundColor: organ.accentColor }"
                  aria-hidden="true"
                />
              </span>

              <span class="min-w-0 flex-1 max-lg:w-full">
                <span
                  class="block font-display text-[1.0625rem] leading-tight break-words [&:lang(bn)]:leading-snug max-lg:line-clamp-2 max-lg:text-[0.9375rem]"
                >
                  {{ organ.name }}
                </span>
                <span
                  class="block text-xs leading-snug text-[var(--color-ink-muted)] max-lg:hidden"
                >
                  <template v-if="organ.structureCount !== undefined">
                    {{ t('explore.library.structures', { count: organ.structureCount }) }}
                  </template>
                  <template v-else-if="organ.bodySystem">{{ organ.bodySystem.name }}</template>
                </span>
              </span>

              <span
                v-if="currentSlug === organ.slug"
                class="size-2 shrink-0 rounded-full bg-[var(--color-accent-strong)] max-lg:hidden"
                aria-hidden="true"
              />
            </button>
          </li>
        </ul>
      </template>

      <!--
        The coming-soon rows: the taxonomy handover 16 seeded, rendered as
        what they are, behind one disclosure after everything a student can
        open. A <li> and a <span>, never a <button> — the row has no model to
        open, so the honest control is no control. Left out of the phone strip,
        where a row of inert tiles would push the openable organs off screen.
      -->
      <div
        v-if="upcoming.length > 0"
        class="mt-2 border-t border-[var(--color-hairline)] pt-2 max-lg:hidden"
      >
        <button
          type="button"
          class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-tile px-2 py-2 text-left text-label uppercase text-[var(--color-ink-soft)] transition-colors duration-[var(--duration-quick)] hover:bg-[var(--color-paper)] hover:text-[var(--color-ink)] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[var(--color-accent-strong)]"
          :aria-expanded="upcomingOpen"
          aria-controls="organ-library-upcoming"
          @click="upcomingOpen = !upcomingOpen"
        >
          <span>
            {{ t('explore.library.coming_soon') }}
            <span class="ml-1 tabular-nums text-[var(--color-ink-muted)]"
              >({{ n(upcoming.length) }})</span
            >
          </span>
          <Icon
            name="chevron-down"
            class="size-4 shrink-0 transition-transform duration-[var(--duration-quick)] motion-reduce:transition-none"
            :class="upcomingOpen ? 'rotate-180' : ''"
          />
        </button>

        <div v-show="upcomingOpen" id="organ-library-upcoming" class="pb-1">
          <template v-for="group in upcomingGroups" :key="group.key">
            <h3 class="px-2 pb-1 pt-2 text-xs font-medium text-[var(--color-ink-muted)]">
              {{ group.name }}
            </h3>
            <!--
              Recessed by colour token, never by an opacity on the row: the
              caption is a verified pairing on --color-surface
              (design/palette.ts ATELIER_CONTRAST_PAIRINGS). The swatch carries
              the fade instead — aria-hidden decoration with no ratio to lose.
            -->
            <ul
              :aria-label="t('explore.library.coming_soon_group', { group: group.name })"
              class="space-y-0.5"
            >
              <li
                v-for="organ in group.organs"
                :key="organ.id"
                class="flex items-center gap-2.5 px-2 py-1 text-sm text-[var(--color-ink-soft)]"
              >
                <span
                  class="size-2.5 shrink-0 rounded-full opacity-40"
                  :style="{ backgroundColor: organ.accentColor }"
                  aria-hidden="true"
                />
                <span class="min-w-0 flex-1">{{ organ.name }}</span>
                <span class="sr-only">{{ t('explore.library.coming_soon_sr') }}</span>
              </li>
            </ul>
          </template>
        </div>
      </div>
    </div>

    <!--
      A count rather than the reference's "View all organs →". This panel is
      already the whole library, so that link would go to the page it is on.
    -->
    <footer
      v-if="totalCount > 0"
      class="flex items-center gap-1.5 border-t border-[var(--color-hairline)] px-4 py-3 text-xs text-[var(--color-ink-muted)] max-lg:hidden"
    >
      <Icon name="cube" class="size-3.5 shrink-0" />
      <span>
        {{ t('explore.library.footer', { organs: organs.length, systems: systemCount }) }}
        <template v-if="upcoming.length > 0">
          &middot; {{ t('explore.library.footer_upcoming', { count: upcoming.length }) }}
        </template>
      </span>
    </footer>
  </section>
</template>
