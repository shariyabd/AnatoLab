<script setup lang="ts">
import {
  computed,
  onBeforeUnmount,
  onMounted,
  ref,
  shallowRef,
  unref,
  useTemplateRef,
  watch,
} from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import LivingEventFeed from '@/Components/Living/LivingEventFeed.vue'
import LivingLayersPanel from '@/Components/Living/LivingLayersPanel.vue'
import LivingLinkArcs from '@/Components/Living/LivingLinkArcs.vue'
import LivingOrganDrawer from '@/Components/Living/LivingOrganDrawer.vue'
import LivingScenarioBar from '@/Components/Living/LivingScenarioBar.vue'
import LivingStage from '@/Components/Living/LivingStage.vue'
import LivingTourCard from '@/Components/Living/LivingTourCard.vue'
import LivingTourPicker from '@/Components/Living/LivingTourPicker.vue'
import LivingVitalsPanel from '@/Components/Living/LivingVitalsPanel.vue'
import {
  TOURS,
  linkForEvent,
  localiseOrgans,
  type ActiveLink,
  type LivingTourKey,
} from '@/Components/Living/livingText'
import { useLivingBody } from '@/composables/useLivingBody'
import { useI18n } from '@/i18n'
import type { LivingFeedEvent, LivingLayer, LivingOrgan } from '@/types/living'

/**
 * The Living Body — handover 19, contract C6.
 *
 * A whole person, alive: the heart beats at the rate on the vitals panel, the
 * lungs and diaphragm breathe, blood runs red out and blue back, a meal moves
 * through the gut, and nerves and hormones carry messages that the feed puts
 * into words and the arcs draw between organs.
 *
 * The page owns layout and page state (tours, arcs, which panel is open);
 * `useLivingBody` owns the 3D viewer and is the only thing that talks to it
 * (invariant 3). Hover chips are drawn by the library itself.
 *
 * Layout: at `lg` and up the stage fills the viewport height with glass panels
 * floating over it — scenarios on top, layers or the organ drawer on the left,
 * vitals and the event feed on the right. Below `lg` the stage comes first and
 * the panels become tabs under it, like a bottom sheet.
 */
defineOptions({ inheritAttrs: false })

const props = defineProps<{
  organs: LivingOrgan[]
  layers: LivingLayer[]
  manifestUrl: string
}>()

const { t, n, locale } = useI18n()

/** Organ and system names in the reader's language (glossary terms until Bangla rows exist). */
const localOrgans = computed(() => localiseOrgans(props.organs, t, locale.value))

const stage = useTemplateRef<InstanceType<typeof LivingStage>>('stage')
const host = computed<HTMLElement | null>(() => unref(stage.value?.host) ?? null)

const organsBySlug = computed(() => new Map(localOrgans.value.map((organ) => [organ.slug, organ])))

// ------------------------------------------------------------------- arcs

const links = shallowRef<readonly ActiveLink[]>([])
const LINK_LIFETIME_MS = 2800
const MAX_LINKS = 4
let nextLinkId = 1
const linkTimers = new Set<ReturnType<typeof setTimeout>>()

function onEvent(event: LivingFeedEvent): void {
  const spec = linkForEvent(event)
  if (spec === null) return
  const link: ActiveLink = { ...spec, id: nextLinkId++ }
  links.value = [...links.value, link].slice(-MAX_LINKS)
  const timer = setTimeout(() => {
    linkTimers.delete(timer)
    links.value = links.value.filter((candidate) => candidate.id !== link.id)
  }, LINK_LIFETIME_MS)
  linkTimers.add(timer)
}

// ------------------------------------------------------------------ viewer

const body = useLivingBody({
  container: host,
  organs: localOrgans.value,
  layers: props.layers,
  manifestUrl: props.manifestUrl,
  canvasLabel: t('living.page.canvas_label'),
  on: {
    event: onEvent,
    selected: (slug) => {
      if (slug !== null) mobileTab.value = 'organ'
    },
    ready: openDeepLink,
  },
})

// A language switch keeps this page mounted and sends new props: the 3D hover
// chip follows the rest of the page into the new language without a reload.
watch(localOrgans, (organs) => body.relabel(organs))
// The canvas's accessible name follows too; the library only sets it once.
watch(locale, () => {
  host.value?.querySelector('canvas')?.setAttribute('aria-label', t('living.page.canvas_label'))
})

/**
 * `/living-body?organ=<slug>` (the Atlas card's "See it live"): select that
 * organ and fly to it once the body is drawn. An organ drawn by a hidden
 * layer (the biceps, in the muscles) switches its layer on first.
 */
function openDeepLink(): void {
  if (typeof window === 'undefined') return
  const slug = new URLSearchParams(window.location.search).get('organ')
  if (slug === null || !organsBySlug.value.has(slug)) return
  const organ = organsBySlug.value.get(slug)
  if (organ?.sex !== null && organ?.sex !== undefined && organ.sex !== body.sex.value) {
    body.setSex(organ.sex)
  }
  selectAndFocus(slug)
}

const selectedOrgan = computed<LivingOrgan | null>(() => {
  const slug = body.selectedSlug.value
  return slug === null ? null : (organsBySlug.value.get(slug) ?? null)
})

/** Panels float over the canvas, so every flight keeps some body around the organ. */
const FOCUS_SCALE = 2.6
const TOUR_FOCUS_SCALE = 2.6

function focusOrgan(slug: string): void {
  void body.focusOrgan(slug, FOCUS_SCALE)
}

function selectAndFocus(slug: string): void {
  body.selectOrgan(slug)
  void body.focusOrgan(slug, FOCUS_SCALE)
}

// ------------------------------------------------------------------- tours

const activeTour = ref<LivingTourKey | null>(null)
const tourStep = ref(0)
/** X-ray as it was before the tour; tours look through the ribs and restore it after. */
let xrayBeforeTour: boolean | null = null

function goToStep(index: number): void {
  const tour = TOURS.find((candidate) => candidate.key === activeTour.value)
  const step = tour?.steps[index]
  if (tour === undefined || step === undefined) return
  tourStep.value = index
  if (step.organ === null) {
    body.hoverOrgan(null)
    body.resetView()
    return
  }
  body.hoverOrgan(step.organ)
  void body.focusOrgan(step.organ, TOUR_FOCUS_SCALE)
}

function startTour(key: LivingTourKey): void {
  const tour = TOURS.find((candidate) => candidate.key === key)
  if (tour === undefined) return
  body.selectOrgan(null)
  if (xrayBeforeTour === null) xrayBeforeTour = body.xray.value
  body.setXray(true)
  activeTour.value = key
  if (body.scenario.value !== tour.scenario || key === 'meal') body.setScenario(tour.scenario)
  if (!body.playing.value) body.play()
  mobileTab.value = 'tours'
  goToStep(0)
}

function exitTour(): void {
  activeTour.value = null
  tourStep.value = 0
  if (xrayBeforeTour !== null) body.setXray(xrayBeforeTour)
  xrayBeforeTour = null
  body.hoverOrgan(null)
  body.resetView()
}

// ------------------------------------------------------------------ layout

const DESKTOP_QUERY = '(min-width: 1024px)'
const isDesktop = ref(
  typeof window !== 'undefined' &&
    typeof window.matchMedia === 'function' &&
    window.matchMedia(DESKTOP_QUERY).matches,
)
let desktopQuery: MediaQueryList | null = null
const onDesktopChange = (event: MediaQueryListEvent): void => {
  isDesktop.value = event.matches
}

type MobileTab = 'vitals' | 'events' | 'controls' | 'tours' | 'organ'
const mobileTab = ref<MobileTab>('vitals')
// The organ tab appears first while an organ is selected, so the tab a tap
// just opened is never scrolled out of sight at the end of the row.
const mobileTabs = computed<{ key: MobileTab; label: string; icon: string }[]>(() => [
  ...(selectedOrgan.value === null
    ? []
    : [{ key: 'organ' as const, label: selectedOrgan.value.name, icon: 'info' }]),
  { key: 'vitals', label: t('living.panels.vitals'), icon: 'heart-pulse' },
  { key: 'events', label: t('living.panels.events'), icon: 'bell' },
  { key: 'controls', label: t('living.panels.controls'), icon: 'layers' },
  { key: 'tours', label: t('living.panels.tours'), icon: 'compass' },
])

const touch = ref(false)

onMounted(() => {
  if (typeof window.matchMedia === 'function') {
    desktopQuery = window.matchMedia(DESKTOP_QUERY)
    isDesktop.value = desktopQuery.matches
    desktopQuery.addEventListener('change', onDesktopChange)
    touch.value = window.matchMedia('(pointer: coarse)').matches
  }
})

onBeforeUnmount(() => {
  desktopQuery?.removeEventListener('change', onDesktopChange)
  for (const timer of linkTimers) clearTimeout(timer)
  linkTimers.clear()
})

const failedLayerNames = computed(() =>
  body.failedLayers.value.map((key) => t(`living.layers.${key}`)).join(', '),
)
</script>

<template>
  <Head :title="t('living.page.head_title')" />

  <div
    v-if="layers.length === 0"
    class="mx-auto max-w-xl py-16 text-center"
    data-testid="living-empty"
  >
    <Icon name="activity" class="mx-auto size-10 text-[var(--color-accent)]" />
    <h1 class="mt-4 font-serif text-[1.75rem] font-semibold">{{ t('living.empty.title') }}</h1>
    <p class="mt-2 text-[var(--color-ink-soft)]">{{ t('living.empty.body') }}</p>
    <Link
      href="/explore"
      class="mt-6 inline-flex items-center gap-2 rounded-full bg-[var(--color-accent-strong)] px-5 py-2.5 font-semibold text-[var(--color-on-accent)]"
    >
      {{ t('living.empty.action') }}
      <Icon name="arrow-right" class="size-4" />
    </Link>
  </div>

  <div v-else class="living-page -mt-4 flex min-w-0 flex-col gap-3">
    <LivingStage
      ref="stage"
      :label="t('living.page.stage_label')"
      :busy="body.isLoading.value"
      class="w-full rounded-[1.25rem] shadow-card"
      :class="isDesktop ? 'h-[calc(100svh-6.5rem)] min-h-[38rem]' : 'h-[62svh] min-h-[24rem]'"
    >
      <h1 class="sr-only">{{ t('living.page.title') }}</h1>

      <!-- Communication arcs, under the panels. -->
      <LivingLinkArcs
        :links="links"
        :project="body.projectOrgan"
        :reduced-motion="body.reducedMotion"
      />

      <!-- Top: scenario, play, speed. -->
      <div class="absolute inset-x-0 top-0 z-20 flex flex-col items-center gap-1.5 p-3 lg:p-4">
        <LivingScenarioBar
          class="w-full max-w-[46rem]"
          :scenario="body.scenario.value"
          :playing="body.playing.value"
          :speed="body.speed.value"
          :compact="!isDesktop"
          @update:scenario="body.setScenario"
          @update:speed="body.setSpeed"
          @toggle="body.togglePlay"
        />
      </div>

      <!-- Left: layers + tours, or the organ drawer. -->
      <aside
        v-if="isDesktop"
        class="living-glass living-scroll absolute top-[5.25rem] left-4 z-10 flex w-[19rem] flex-col overflow-y-auto rounded-2xl p-4 xl:w-[21rem]"
        :class="selectedOrgan ? 'bottom-4' : 'max-h-[calc(100%-6.25rem)]'"
        :aria-label="selectedOrgan ? t('living.drawer.tabs_label') : t('living.controls.layers')"
      >
        <LivingOrganDrawer
          v-if="selectedOrgan"
          class="min-h-0 flex-1"
          :organ="selectedOrgan"
          :scenario="body.scenario.value"
          :vitals="body.vitals.value"
          :xray="body.xray.value"
          @update:xray="body.setXray"
          @close="body.selectOrgan(null)"
          @focus="focusOrgan"
        />
        <template v-else>
          <LivingLayersPanel
            :layers="layers"
            :visibility="body.layerVisibility.value"
            :failed-layers="body.failedLayers.value"
            :xray="body.xray.value"
            :sex="body.sex.value"
            :low-power="body.lowPower.value"
            @set-layer="body.setLayerVisible"
            @update:xray="body.setXray"
            @update:sex="body.setSex"
            @update:low-power="body.setLowPower"
            @reset-view="body.resetView"
            @empty-bladder="body.emptyBladder"
          />
        </template>
      </aside>

      <!-- Right: vitals + event feed. -->
      <aside
        v-if="isDesktop"
        class="absolute top-[5.25rem] right-4 bottom-4 z-10 flex w-[19rem] flex-col gap-3 xl:w-[21rem]"
        :aria-label="t('living.vitals.title')"
      >
        <div class="living-glass living-scroll shrink-0 overflow-y-auto rounded-2xl p-3.5">
          <LivingVitalsPanel
            :vitals="body.vitals.value"
            :playing="body.playing.value"
            :speed="body.speed.value"
            :low-power="body.lowPower.value"
          />
        </div>
        <div class="living-glass flex min-h-[9rem] flex-1 flex-col rounded-2xl p-3.5">
          <LivingEventFeed
            class="min-h-0 flex-1"
            :events="body.events.value"
            :organs="organsBySlug"
            @clear="body.clearEvents"
            @focus="selectAndFocus"
          />
        </div>
      </aside>

      <!-- Phone HUD: the two numbers that prove it is alive. -->
      <div
        v-if="!isDesktop && body.vitals.value"
        class="pointer-events-none absolute bottom-9 left-3 z-10 flex gap-1.5"
        data-testid="living-hud"
      >
        <span
          class="living-glass flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[0.8125rem] font-semibold tabular-nums"
        >
          <Icon name="heart-pulse" class="size-4 text-[var(--lab-heart)]" />
          {{ n(Math.round(body.vitals.value.heartRate)) }}
          <span class="text-[0.6875rem] font-normal text-[var(--lab-muted)]">{{
            t('living.vitals.bpm')
          }}</span>
        </span>
        <span
          class="living-glass flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[0.8125rem] font-semibold tabular-nums"
        >
          <Icon name="lungs" class="size-4 text-[var(--lab-breath)]" />
          {{ n(Math.round(body.vitals.value.respiratoryRate)) }}
          <span class="text-[0.6875rem] font-normal text-[var(--lab-muted)]">{{
            t('living.vitals.per_minute')
          }}</span>
        </span>
      </div>

      <!-- Foot of the stage: the scenario in a sentence and the guided tours, or the active tour. -->
      <div
        v-if="isDesktop && body.isAvailable.value"
        class="absolute bottom-4 left-1/2 z-20 flex w-[min(36rem,calc(100%_-_42rem))] min-w-[22rem] -translate-x-1/2 flex-col items-center gap-2 xl:w-[min(38rem,calc(100%_-_46rem))]"
      >
        <LivingTourCard
          v-if="activeTour"
          :tour="activeTour"
          :step="tourStep"
          @next="goToStep(tourStep + 1)"
          @back="goToStep(tourStep - 1)"
          @exit="exitTour"
        />
        <template v-else>
          <p
            class="rounded-2xl bg-[rgb(15_11_9/0.55)] px-3.5 py-1.5 text-center text-[0.8125rem] leading-snug text-[var(--lab-ink-soft)] backdrop-blur-sm"
            data-testid="living-scenario-hint"
          >
            {{ t(`living.scenario_hint.${body.scenario.value}`) }}
          </p>
          <LivingTourPicker inline :active="activeTour" @start="startTour" />
        </template>
      </div>

      <!-- Loading veil. -->
      <div
        v-if="body.isLoading.value"
        class="pointer-events-none absolute inset-0 z-[15] flex items-center justify-center"
        role="status"
        data-testid="living-loading"
      >
        <div
          class="living-glass flex w-[16rem] flex-col items-center gap-2 rounded-2xl px-5 py-4 text-center"
        >
          <Icon name="heart-pulse" class="living-beat size-7 text-[var(--lab-heart)]" />
          <p class="text-[0.875rem] font-medium">{{ t('living.loading.title') }}</p>
          <div class="h-1 w-full overflow-hidden rounded-full bg-[rgb(255_236_222/0.12)]">
            <span
              class="block h-full rounded-full bg-[var(--lab-accent)] transition-[width] duration-300"
              :style="{ width: `${Math.round(body.progress.value * 100)}%` }"
            />
          </div>
          <p v-if="body.totalCount.value > 0" class="text-[0.75rem] text-[var(--lab-muted)]">
            {{
              t('living.loading.progress', {
                loaded: body.loadedCount.value,
                total: body.totalCount.value,
              })
            }}
          </p>
        </div>
      </div>

      <!-- No WebGL: the numbers still live (headless model). -->
      <div
        v-if="!body.isAvailable.value"
        class="absolute inset-x-4 top-1/2 z-[15] mx-auto max-w-md -translate-y-1/2"
        role="alert"
        data-testid="living-fallback"
      >
        <div class="living-glass rounded-2xl p-5">
          <p class="font-semibold">{{ t('living.fallback.title') }}</p>
          <p class="mt-1.5 text-[0.875rem] leading-relaxed text-[var(--lab-ink-soft)]">
            {{ t('living.fallback.body') }}
          </p>
        </div>
      </div>

      <p
        v-else-if="body.failedLayers.value.length > 0 && !body.isLoading.value"
        class="absolute bottom-16 left-1/2 z-10 -translate-x-1/2 rounded-full bg-[rgb(90_30_20/0.8)] px-3 py-1 text-[0.75rem] text-[#ffd9cf]"
        role="status"
      >
        {{ t('living.fallback.failed_layers', { layers: failedLayerNames }) }}
      </p>
    </LivingStage>

    <!-- Phone and tablet: the panels as a sheet of tabs under the stage. -->
    <section
      v-if="!isDesktop"
      class="living-lab living-sheet -mt-6 rounded-t-[1.25rem] rounded-b-[1.25rem] px-3 pt-2 pb-4"
      :aria-label="t('living.panels.mobile_label')"
      data-testid="living-mobile-panels"
    >
      <span
        class="mx-auto mb-2 block h-1 w-10 rounded-full bg-[var(--lab-line-strong)]"
        aria-hidden="true"
      />
      <p class="mb-2 px-1 text-[0.8125rem] leading-snug text-[var(--lab-ink-soft)]">
        {{ t(`living.scenario_hint.${body.scenario.value}`) }}
      </p>
      <div
        role="tablist"
        :aria-label="t('living.panels.mobile_label')"
        class="living-scroll flex gap-1 overflow-x-auto pb-2"
      >
        <button
          v-for="tab in mobileTabs"
          :id="`living-tab-${tab.key}`"
          :key="tab.key"
          type="button"
          role="tab"
          :aria-selected="mobileTab === tab.key ? 'true' : 'false'"
          :aria-controls="`living-tabpanel-${tab.key}`"
          class="living-tab flex shrink-0 cursor-pointer items-center gap-1.5 rounded-full px-3 py-2 text-[0.8125rem] font-medium"
          :class="{ 'is-active': mobileTab === tab.key }"
          :data-testid="`living-tab-${tab.key}`"
          @click="mobileTab = tab.key"
        >
          <Icon :name="tab.icon" class="size-4" />
          {{ tab.label }}
        </button>
      </div>

      <div
        :id="`living-tabpanel-${mobileTab}`"
        role="tabpanel"
        :aria-labelledby="`living-tab-${mobileTab}`"
        class="pt-1"
      >
        <LivingVitalsPanel
          v-if="mobileTab === 'vitals'"
          :vitals="body.vitals.value"
          :playing="body.playing.value"
          :speed="body.speed.value"
          :low-power="body.lowPower.value"
        />
        <LivingEventFeed
          v-else-if="mobileTab === 'events'"
          class="max-h-[26rem]"
          :events="body.events.value"
          :organs="organsBySlug"
          @clear="body.clearEvents"
          @focus="selectAndFocus"
        />
        <div v-else-if="mobileTab === 'controls'" class="flex flex-col gap-4">
          <div class="flex items-center justify-between gap-3 px-1">
            <span class="text-[0.875rem] font-medium">{{ t('living.controls.speed') }}</span>
            <div class="flex gap-1" role="group" :aria-label="t('living.controls.speed')">
              <button
                v-for="value in [0.5, 1, 2, 4]"
                :key="value"
                type="button"
                class="living-tab cursor-pointer rounded-full px-3 py-1.5 text-[0.8125rem] font-semibold"
                :class="{ 'is-active': body.speed.value === value }"
                :aria-pressed="body.speed.value === value ? 'true' : 'false'"
                @click="body.setSpeed(value)"
              >
                {{ t('living.controls.speed_value', { speed: value }) }}
              </button>
            </div>
          </div>
          <LivingLayersPanel
            :layers="layers"
            :visibility="body.layerVisibility.value"
            :failed-layers="body.failedLayers.value"
            :xray="body.xray.value"
            :sex="body.sex.value"
            :low-power="body.lowPower.value"
            @set-layer="body.setLayerVisible"
            @update:xray="body.setXray"
            @update:sex="body.setSex"
            @update:low-power="body.setLowPower"
            @reset-view="body.resetView"
            @empty-bladder="body.emptyBladder"
          />
        </div>
        <div v-else-if="mobileTab === 'tours'" class="flex flex-col gap-3">
          <LivingTourCard
            v-if="activeTour"
            :tour="activeTour"
            :step="tourStep"
            @next="goToStep(tourStep + 1)"
            @back="goToStep(tourStep - 1)"
            @exit="exitTour"
          />
          <LivingTourPicker :active="activeTour" @start="startTour" />
        </div>
        <LivingOrganDrawer
          v-else-if="mobileTab === 'organ' && selectedOrgan"
          :organ="selectedOrgan"
          :scenario="body.scenario.value"
          :vitals="body.vitals.value"
          :xray="body.xray.value"
          @update:xray="body.setXray"
          @close="
            () => {
              body.selectOrgan(null)
              mobileTab = 'vitals'
            }
          "
          @focus="focusOrgan"
        />
      </div>
    </section>

    <footer
      class="flex flex-col gap-0.5 px-1 text-[0.75rem] text-[var(--color-ink-muted)] sm:flex-row sm:justify-between sm:gap-4"
    >
      <p>{{ t('living.page.illustrative_note') }}</p>
      <p>{{ t('living.page.attribution') }}</p>
    </footer>
  </div>
</template>

<style scoped>
.living-sheet {
  position: relative;
  z-index: 1;
  background: linear-gradient(180deg, #241c18 0%, #1b1512 100%);
  box-shadow: 0 -12px 30px -18px rgb(0 0 0 / 0.6);
}
.living-tab {
  color: var(--lab-ink-soft);
  border: 1px solid var(--lab-line);
}
.living-tab.is-active {
  background: var(--lab-ink);
  border-color: var(--lab-ink);
  color: #221b17;
}
.living-beat {
  animation: living-beat 0.86s ease-in-out infinite;
}
@keyframes living-beat {
  0%,
  100% {
    transform: scale(1);
  }
  14% {
    transform: scale(1.18);
  }
  28% {
    transform: scale(1);
  }
  42% {
    transform: scale(1.1);
  }
}
@media (prefers-reduced-motion: reduce) {
  .living-beat {
    animation: none;
  }
}
</style>
