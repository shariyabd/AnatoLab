<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, toRef, unref, useTemplateRef, watch } from 'vue'
import { Head } from '@inertiajs/vue3'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import AtlasControlBar from '@/Components/Atlas/AtlasControlBar.vue'
import AtlasFallback from '@/Components/Atlas/AtlasFallback.vue'
import AtlasLayerPanel from '@/Components/Atlas/AtlasLayerPanel.vue'
import AtlasLoadingOverlay from '@/Components/Atlas/AtlasLoadingOverlay.vue'
import AtlasOrganCard from '@/Components/Atlas/AtlasOrganCard.vue'
import AtlasOrganList from '@/Components/Atlas/AtlasOrganList.vue'
import AtlasStage from '@/Components/Atlas/AtlasStage.vue'
import AtlasSystemLegend from '@/Components/Atlas/AtlasSystemLegend.vue'
import {
  UiBadge,
  UiButton,
  UiEmptyState,
  UiInput,
  UiPageHeader,
  UiTabs,
  type UiTab,
} from '@/Components/Ui'
import { useBodyAtlas } from '@/composables/useBodyAtlas'
import { useBodyAtlasPractice } from '@/composables/useBodyAtlasPractice'
import { useSound } from '@/composables/useSound'
import { useI18n } from '@/i18n'
import type { AtlasLayer, AtlasOrgan, AtlasSystem } from '@/types/atlas'

/**
 * Body Atlas — handover 18 C6, on the BodyParts3D body since handover 19
 * (lane B-ATLAS-V2).
 *
 * The whole body in layers: translucent skin, skeleton, muscles, arteries,
 * veins, nerves, lymphatics and organs, every organ in its true place and every
 * one selectable. The page owns the layout and the page state; `useBodyAtlas`
 * owns the 3D atlas and is the only thing that talks to it (invariant 3). Hover
 * chips are drawn by the library itself, imperatively, so a pointer move never
 * re-renders Vue.
 *
 * Layout: at `lg` and up the stage sits between a systems / layers / organs
 * panel and the selected-organ card. Below `lg` the canvas comes first and the
 * panels become tabs underneath it, so a phone opens on the body, not a list.
 *
 * `?organ=slug` selects and flies to that organ once the atlas is ready (its
 * layer, and for a female organ the female body, are switched on first), and
 * the URL follows the selection (replaceState — no history entry per click).
 */
const props = defineProps<{
  organs: AtlasOrgan[]
  layers: AtlasLayer[]
  systems: AtlasSystem[]
}>()

const { t, intlLocale } = useI18n()

const stage = useTemplateRef<InstanceType<typeof AtlasStage>>('stage')
const host = computed<HTMLElement | null>(() => unref(stage.value?.host) ?? null)
const stageRoot = computed<HTMLElement | null>(() => unref(stage.value?.root) ?? null)

const { play } = useSound()
const practice = useBodyAtlasPractice()

const deepLinkSlug = readDeepLink()
let deepLinkPending = deepLinkSlug !== null

const atlas = useBodyAtlas({
  container: host,
  organs: toRef(props, 'organs'),
  layers: toRef(props, 'layers'),
  canvasLabel: t('atlas.stage.canvas_label'),
  on: {
    selected: onSelected,
    ready: onReady,
  },
})

/** Only one reproductive set is ever drawn; the list follows the body. */
const bodyOrgans = computed<AtlasOrgan[]>(() =>
  props.organs
    .filter((organ) => organ.sex === null || organ.sex === atlas.sex.value)
    .slice()
    .sort((a, b) => a.name.localeCompare(b.name, intlLocale.value)),
)

const hasSexedOrgans = computed(() => props.organs.some((organ) => organ.sex !== null))

const selectedOrgan = computed<AtlasOrgan | null>(
  () => props.organs.find((organ) => organ.slug === atlas.selectedSlug.value) ?? null,
)

const systemCounts = computed<Record<string, number>>(() => {
  const counts: Record<string, number> = {}
  for (const organ of bodyOrgans.value) {
    counts[organ.system.slug] = (counts[organ.system.slug] ?? 0) + 1
  }
  return counts
})

/** Dimmed in the list: other systems while one is isolated, and hidden systems. */
const fadedSlugs = computed<string[]>(() => {
  const isolated = atlas.isolatedSystem.value
  const hiddenSystems = atlas.hiddenSystems.value
  return props.organs
    .filter(
      (organ) =>
        (isolated !== null && organ.system.slug !== isolated) ||
        hiddenSystems.includes(organ.system.slug),
    )
    .map((organ) => organ.slug)
})

/** Organs that cannot draw: their own model failed, or every layer they live in did. */
const unavailableSlugs = computed<string[]>(() =>
  props.organs
    .filter((organ) => {
      if (atlas.failedSlugs.value.includes(organ.slug)) return true
      if (organ.source.kind !== 'layer' || organ.source.parts.length === 0) return false
      return organ.source.parts.every((part) => atlas.failedLayers.value.includes(part.layer))
    })
    .map((organ) => organ.slug),
)

const failedLayerCount = computed(() => atlas.failedLayers.value.length)
/**
 * Every organ the atlas holds — both reproductive sets included — so the
 * header reads the same (44) whichever body is showing; the list below follows
 * the body.
 */
const organCount = computed(() => props.organs.length)

// ------------------------------------------------------------------ selection

let selectingFromDeepLink = false

function onSelected(slug: string | null): void {
  if (slug !== null) {
    // A deep link selects before anyone has touched the page; no cue for that.
    if (!selectingFromDeepLink) play('select')
  }
  syncUrl(slug)
}

function onReady(): void {
  if (!deepLinkPending || deepLinkSlug === null) return
  deepLinkPending = false
  const organ = props.organs.find((candidate) => candidate.slug === deepLinkSlug)
  if (organ === undefined || unavailableSlugs.value.includes(organ.slug)) return
  if (organ.sex !== null && organ.sex !== atlas.sex.value) atlas.setSex(organ.sex)
  selectingFromDeepLink = true
  atlas.selectOrgan(organ.slug)
  selectingFromDeepLink = false
  void atlas.focusOrgan(organ.slug)
}

function selectFromList(slug: string): void {
  atlas.selectOrgan(slug)
  void atlas.focusOrgan(slug)
  // On a phone the list sits below the body and the card: bring the body
  // (and the card under it) back into view, or the tap seems to do nothing.
  if (!isDesktop.value && typeof stageRoot.value?.scrollIntoView === 'function') {
    const reduce =
      typeof window.matchMedia === 'function' &&
      window.matchMedia('(prefers-reduced-motion: reduce)').matches
    stageRoot.value.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' })
  }
}

function clearSelection(): void {
  atlas.selectOrgan(null)
}

function readDeepLink(): string | null {
  if (typeof window === 'undefined') return null
  const slug = new URLSearchParams(window.location.search).get('organ')
  return slug !== null && /^[a-z0-9-]+$/.test(slug) ? slug : null
}

function syncUrl(slug: string | null): void {
  if (typeof window === 'undefined') return
  const url = new URL(window.location.href)
  if (slug === null) url.searchParams.delete('organ')
  else url.searchParams.set('organ', slug)
  if (url.href === window.location.href) return
  // Keep Inertia's own history state; only the query changes.
  window.history.replaceState(window.history.state, '', url)
}

// ------------------------------------------------------------------ search

const query = ref('')

// ------------------------------------------------------------------ layout

const DESKTOP_QUERY = '(min-width: 1024px)'
// Read synchronously so a desktop never paints the phone layout for a frame.
const isDesktop = ref(
  typeof window !== 'undefined' &&
    typeof window.matchMedia === 'function' &&
    window.matchMedia(DESKTOP_QUERY).matches,
)
let desktopQuery: MediaQueryList | null = null
const onDesktopChange = (event: MediaQueryListEvent): void => {
  isDesktop.value = event.matches
}

type AsideTab = 'systems' | 'layers' | 'organs'
const asideTab = ref<AsideTab>('systems')
const asideTabs = computed<UiTab[]>(() => [
  { key: 'systems', label: t('atlas.panels.systems') },
  { key: 'layers', label: t('atlas.panels.layers') },
  { key: 'organs', label: t('atlas.panels.organs') },
])
const asideTabModel = computed<string>({
  get: () => asideTab.value,
  set: (key) => {
    if (key === 'systems' || key === 'layers' || key === 'organs') asideTab.value = key
  },
})

// Typing in the search field shows the results, wherever the panel was.
watch(query, (value) => {
  if (value.trim() !== '') asideTab.value = 'organs'
})

// On a phone the selected organ's card sits right under the body, and the
// panels are tabs below it: four pills do not fit a 360px card.
const mobileTab = ref<AsideTab>('systems')
const mobileTabModel = computed<string>({
  get: () => mobileTab.value,
  set: (key) => {
    if (key === 'systems' || key === 'layers' || key === 'organs') mobileTab.value = key
  },
})
watch(query, (value) => {
  if (value.trim() !== '') mobileTab.value = 'organs'
})

// ------------------------------------------------------------------ fullscreen

const canFullscreen = ref(false)
const isFullscreen = ref(false)

function onFullscreenChange(): void {
  isFullscreen.value =
    document.fullscreenElement !== null && document.fullscreenElement === stageRoot.value
}

async function toggleFullscreen(): Promise<void> {
  try {
    if (document.fullscreenElement !== null) await document.exitFullscreen()
    else await stageRoot.value?.requestFullscreen()
  } catch {
    // Refused by the browser (no user activation, iframe policy): nothing to undo.
  }
}

onMounted(() => {
  if (typeof window.matchMedia === 'function') {
    desktopQuery = window.matchMedia(DESKTOP_QUERY)
    isDesktop.value = desktopQuery.matches
    desktopQuery.addEventListener('change', onDesktopChange)
  }
  canFullscreen.value =
    document.fullscreenEnabled === true &&
    typeof HTMLElement.prototype.requestFullscreen === 'function'
  document.addEventListener('fullscreenchange', onFullscreenChange)
})

onBeforeUnmount(() => {
  desktopQuery?.removeEventListener('change', onDesktopChange)
  document.removeEventListener('fullscreenchange', onFullscreenChange)
})

// ------------------------------------------------------------------ practice

function startPractice(slug: string): void {
  void practice.start(slug)
}
</script>

<template>
  <Head :title="t('atlas.head_title')" />

  <UiPageHeader :eyebrow="t('atlas.eyebrow')" :title="t('atlas.title')" :lead="t('atlas.lead')" />

  <UiEmptyState
    v-if="organs.length === 0 && layers.length === 0"
    class="mt-6 rounded-card bg-[var(--color-surface)] shadow-card"
    icon="body"
    :title="t('atlas.empty.title')"
    :description="t('atlas.empty.description')"
    data-testid="atlas-empty"
  >
    <template #actions>
      <UiButton href="/explore" icon-right="arrow-right">{{ t('atlas.empty.action') }}</UiButton>
    </template>
  </UiEmptyState>

  <AtlasFallback
    v-else-if="!atlas.isAvailable.value"
    class="mt-6"
    :organs="bodyOrgans"
    :systems="systems"
    :detail="atlas.failure.value?.detail ?? null"
  />

  <div
    v-else
    class="mt-6 grid min-w-0 grid-cols-1 items-start gap-5 lg:grid-cols-[17rem_minmax(0,1fr)_19rem] xl:grid-cols-[18rem_minmax(0,1fr)_21rem]"
  >
    <aside
      v-if="isDesktop"
      class="rounded-card bg-[var(--color-surface)] p-4 shadow-card lg:sticky lg:top-24 lg:max-h-[min(80svh,52rem)] lg:overflow-y-auto"
      :aria-label="t('atlas.panels.aside_label')"
    >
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
      <UiTabs
        v-model="asideTabModel"
        class="mt-4"
        :tabs="asideTabs"
        :label="t('atlas.panels.label')"
        variant="pill"
      >
        <template #systems>
          <AtlasSystemLegend
            :systems="systems"
            :counts="systemCounts"
            :hidden-systems="atlas.hiddenSystems.value"
            :isolated-system="atlas.isolatedSystem.value"
            @set-visible="atlas.setSystemVisible"
            @isolate="atlas.isolateSystem"
          />
        </template>
        <template #layers>
          <AtlasLayerPanel
            :layers="layers"
            :visible="atlas.layerVisible.value"
            :status="atlas.layerStatus.value"
            :sex="atlas.sex.value"
            :show-sex="hasSexedOrgans"
            @set-visible="atlas.setLayerVisible"
            @update:sex="atlas.setSex"
          />
        </template>
        <template #organs>
          <AtlasOrganList
            v-model:query="query"
            :searchable="false"
            :organs="bodyOrgans"
            :selected-slug="atlas.selectedSlug.value"
            :hidden-slugs="atlas.hiddenSlugs.value"
            :failed-slugs="unavailableSlugs"
            :faded-slugs="fadedSlugs"
            @select="selectFromList"
            @hover="atlas.hoverOrgan"
            @set-visible="atlas.setOrganVisible"
          />
        </template>
      </UiTabs>
    </aside>

    <AtlasStage
      ref="stage"
      :busy="atlas.isLoading.value"
      :fullscreen="isFullscreen"
      :class="isDesktop ? 'min-w-0' : 'order-first min-w-0 scroll-mt-20'"
    >
      <div
        class="pointer-events-none absolute inset-x-0 top-0 z-10 flex items-start justify-between gap-3 p-3 sm:p-4"
      >
        <SectionLabel
          class="rounded-full bg-[color-mix(in_srgb,var(--color-surface)_85%,transparent)] px-2.5 py-1 backdrop-blur-sm"
        >
          {{ t('atlas.stage.label') }} &middot; {{ t('atlas.stage.count', { count: organCount }) }}
        </SectionLabel>
        <UiBadge
          v-if="failedLayerCount > 0"
          tone="warning"
          size="sm"
          icon="alert"
          data-testid="atlas-failed-count"
        >
          {{ t('atlas.stage.failed_layers', { count: failedLayerCount }) }}
        </UiBadge>
        <p
          v-else
          class="hidden rounded-full bg-[color-mix(in_srgb,var(--color-surface)_85%,transparent)] px-2.5 py-1 text-[0.75rem] text-[var(--color-ink-soft)] backdrop-blur-sm md:block"
        >
          {{ t('atlas.stage.hint') }}
        </p>
      </div>

      <AtlasLoadingOverlay
        v-if="atlas.isLoading.value"
        :progress="atlas.progress.value"
        :loaded="atlas.loadedCount.value"
        :total="atlas.totalCount.value"
      />

      <AtlasControlBar
        :xray="atlas.xray.value"
        :body-opacity="atlas.bodyOpacity.value"
        :auto-rotate="atlas.autoRotate.value"
        :can-auto-rotate="atlas.canAutoRotate"
        :can-fullscreen="canFullscreen"
        :fullscreen="isFullscreen"
        @update:xray="atlas.setXray"
        @update:body-opacity="atlas.setBodyOpacity"
        @update:auto-rotate="atlas.setAutoRotate"
        @reset="atlas.resetView"
        @toggle-fullscreen="toggleFullscreen"
      />
    </AtlasStage>

    <aside v-if="isDesktop" class="lg:sticky lg:top-24" :aria-label="t('atlas.panels.card_label')">
      <AtlasOrganCard
        :organ="selectedOrgan"
        :practice-available="practice.available.value"
        :practice-starting="practice.starting.value !== null"
        :practice-error="practice.error.value"
        :model-failed="selectedOrgan !== null && unavailableSlugs.includes(selectedOrgan.slug)"
        @practice="startPractice"
        @close="clearSelection"
      />
    </aside>

    <AtlasOrganCard
      v-if="!isDesktop && selectedOrgan !== null"
      class="min-w-0"
      :organ="selectedOrgan"
      :practice-available="practice.available.value"
      :practice-starting="practice.starting.value !== null"
      :practice-error="practice.error.value"
      :model-failed="unavailableSlugs.includes(selectedOrgan.slug)"
      @practice="startPractice"
      @close="clearSelection"
    />

    <div
      v-if="!isDesktop"
      class="min-w-0 rounded-card bg-[var(--color-surface)] p-4 shadow-card"
      data-testid="atlas-mobile-panels"
    >
      <UiTabs
        v-model="mobileTabModel"
        :tabs="asideTabs"
        :label="t('atlas.panels.label')"
        variant="pill"
      >
        <template #systems>
          <AtlasSystemLegend
            :systems="systems"
            :counts="systemCounts"
            :hidden-systems="atlas.hiddenSystems.value"
            :isolated-system="atlas.isolatedSystem.value"
            @set-visible="atlas.setSystemVisible"
            @isolate="atlas.isolateSystem"
          />
        </template>
        <template #layers>
          <AtlasLayerPanel
            :layers="layers"
            :visible="atlas.layerVisible.value"
            :status="atlas.layerStatus.value"
            :sex="atlas.sex.value"
            :show-sex="hasSexedOrgans"
            @set-visible="atlas.setLayerVisible"
            @update:sex="atlas.setSex"
          />
        </template>
        <template #organs>
          <AtlasOrganList
            v-model:query="query"
            :organs="bodyOrgans"
            :selected-slug="atlas.selectedSlug.value"
            :hidden-slugs="atlas.hiddenSlugs.value"
            :failed-slugs="unavailableSlugs"
            :faded-slugs="fadedSlugs"
            @select="selectFromList"
            @hover="atlas.hoverOrgan"
            @set-visible="atlas.setOrganVisible"
          />
        </template>
      </UiTabs>
    </div>
  </div>
</template>
