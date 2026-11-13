<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { UiBadge, UiButton, UiCard, UiStat } from '@/Components/Ui'
import { usePrefersReducedMotion } from '@/composables/usePrefersReducedMotion'
import { useI18n } from '@/i18n'

/**
 * The landing page — handover 18, W2-PAGES-A.
 *
 * It still describes what a student *does* rather than what the platform *is*
 * (handover 14, criterion 6), but it now shows it: a collage of the real organ
 * thumbnails, real counts from `HomeStatsService`, and the six things a student
 * can open once signed in.
 *
 * Templates display, they do not query (invariant 8): `organs` and `stats` come
 * from HomeController, and whether the visitor is signed in comes from the
 * shared `auth` prop. When the organ list is empty (a fresh database) the
 * collage falls back to the thumbnail files that ship in public/images/organs.
 *
 * Handover 19: every string is a `home.*` catalog key, and a "whole body"
 * section presents the new capabilities — the complete body, the Living Body,
 * organs that speak, healthy vs unhealthy, Bangla — each with a real count
 * from HomeStatsService (systems, stories, conditions, Bangla-named organs).
 * A card whose count is 0 simply leaves the number out.
 *
 * Motion is decoration only. The float is a CSS animation and the parallax a
 * pointer listener; both are off under prefers-reduced-motion.
 */
interface HomeOrganCard {
  readonly id: string
  readonly slug: string
  readonly name: string
  readonly accentColor: string
  readonly thumbnailUrl: string | null
  readonly bodySystem?: { readonly slug: string; readonly name: string }
  readonly structureCount?: number
}

interface HomeStats {
  readonly organs: number
  readonly structures: number
  readonly questions: number
  readonly lessons: number
  readonly systems?: number
  readonly stories?: number
  readonly conditions?: number
  readonly banglaOrgans?: number
}

const props = withDefaults(
  defineProps<{
    organs?: readonly HomeOrganCard[]
    stats?: HomeStats | null
  }>(),
  { organs: () => [], stats: null },
)

const page = usePage()
const { t, n } = useI18n()
const isSignedIn = computed(() => (page.props.auth?.user ?? null) !== null)
const firstName = computed(() => page.props.auth.user?.name.split(' ')[0] ?? null)

const reducedMotion = usePrefersReducedMotion()

/** The thumbnails that ship with the build, for a database with no organs yet. */
const FALLBACK_SLUGS = ['heart', 'brain', 'lungs', 'kidneys', 'liver', 'eyeball', 'intestine']

/**
 * Where each collage tile floats, in percent of the stage. `depth` scales the
 * parallax so nearer tiles move further; `delay` staggers the float.
 */
const SLOTS = [
  { top: 18, left: 26, size: 46, depth: 14, delay: 0 },
  { top: 4, left: 4, size: 26, depth: 8, delay: -1.6 },
  { top: 2, left: 68, size: 28, depth: 10, delay: -3.1 },
  { top: 60, left: 2, size: 27, depth: 9, delay: -2.2 },
  { top: 64, left: 70, size: 26, depth: 11, delay: -0.8 },
  { top: 44, left: 79, size: 19, depth: 6, delay: -4 },
  { top: 38, left: 0, size: 18, depth: 5, delay: -2.8 },
] as const

interface CollageTile {
  readonly key: string
  readonly name: string
  readonly src: string
  readonly accent: string
}

const collage = computed<readonly CollageTile[]>(() => {
  const source =
    props.organs.length > 0
      ? props.organs.map((organ) => ({
          key: organ.slug,
          name: organ.name,
          src: organ.thumbnailUrl ?? `/images/organs/${organ.slug}.webp`,
          accent: organ.accentColor,
        }))
      : FALLBACK_SLUGS.map((slug) => ({
          key: slug,
          name: slug,
          src: `/images/organs/${slug}.webp`,
          accent: 'var(--color-accent)',
        }))

  // The heart leads when present: it is the organ with the richest content.
  const heartFirst = [...source].sort(
    (a, b) => Number(b.key === 'heart') - Number(a.key === 'heart'),
  )

  return heartFirst.slice(0, SLOTS.length)
})

/**
 * The floating chip beside the collage: how many named structures the lead
 * organ carries, straight from the organ list. Hidden when the count is not
 * known, rather than showing a made-up figure.
 */
const leadOrganChip = computed(() => {
  const lead = props.organs.find((organ) => organ.slug === 'heart') ?? props.organs[0] ?? undefined
  const count = lead?.structureCount

  if (lead === undefined || typeof count !== 'number' || count <= 0) return null

  return { name: lead.name, count }
})

/** Tiles whose image failed to load; they show the accent swatch instead. */
const failed = ref<ReadonlySet<string>>(new Set())

function onTileError(key: string): void {
  failed.value = new Set([...failed.value, key])
}

const pointer = ref({ x: 0, y: 0 })

function onStageMove(event: PointerEvent): void {
  if (reducedMotion.value || event.pointerType === 'touch') return

  const target = event.currentTarget as HTMLElement
  const rect = target.getBoundingClientRect()

  pointer.value = {
    x: (event.clientX - rect.left) / rect.width - 0.5,
    y: (event.clientY - rect.top) / rect.height - 0.5,
  }
}

function onStageLeave(): void {
  pointer.value = { x: 0, y: 0 }
}

function tileStyle(index: number): Record<string, string> {
  const slot = SLOTS[index]!
  const dx = reducedMotion.value ? 0 : pointer.value.x * slot.depth * -2
  const dy = reducedMotion.value ? 0 : pointer.value.y * slot.depth * -2

  return {
    top: `${slot.top}%`,
    left: `${slot.left}%`,
    width: `${slot.size}%`,
    transform: `translate3d(${dx.toFixed(1)}px, ${dy.toFixed(1)}px, 0)`,
    '--float-delay': `${slot.delay}s`,
  }
}

const statItems = computed(() => {
  if (props.stats === null) return []

  const stats = props.stats

  return (
    [
      { key: 'organs', value: stats.organs, icon: 'cube' },
      { key: 'structures', value: stats.structures, icon: 'crosshair' },
      { key: 'questions', value: stats.questions, icon: 'target' },
      { key: 'lessons', value: stats.lessons, icon: 'book-open' },
    ] as const
  ).map((item) => ({
    key: item.key,
    icon: item.icon,
    label: t(`home.stats.${item.key}`),
    hint: t(`home.stats.${item.key}_hint`),
    value: n(item.value),
  }))
})

/** Signed-in visitors go straight to the feature; guests are asked to register first. */
function gated(href: string): string {
  return isSignedIn.value ? href : '/register'
}

interface Capability {
  readonly key: string
  readonly icon: string
  readonly href: string
  /** The headline count, already localised; null when there is nothing real to show. */
  readonly figure: string | null
  readonly detail: string | null
  readonly badge: string | null
}

/**
 * The handover 19 capability cards. Counts come from HomeStatsService; a zero
 * or missing count drops the figure rather than advertising "0 conditions".
 */
const capabilities = computed<readonly Capability[]>(() => {
  const stats = props.stats
  const count = (value: number | undefined, key: string): string | null =>
    typeof value === 'number' && value > 0 ? t(key, { count: value }) : null

  return [
    {
      key: 'organs',
      icon: 'body',
      href: gated('/atlas'),
      figure: count(stats?.organs, 'home.body.organs_count'),
      detail: count(stats?.systems, 'home.body.organs_systems'),
      badge: null,
    },
    {
      key: 'living',
      icon: 'activity',
      href: gated('/living-body'),
      figure: null,
      detail: null,
      badge: t('home.body.living_badge'),
    },
    {
      key: 'speak',
      icon: 'volume',
      href: gated('/explore'),
      figure: count(stats?.stories, 'home.body.speak_count'),
      detail: null,
      badge: null,
    },
    {
      key: 'health',
      icon: 'heart-pulse',
      href: gated('/explore'),
      figure: count(stats?.conditions, 'home.body.health_count'),
      detail: t('home.body.health_note'),
      badge: null,
    },
    {
      key: 'bangla',
      icon: 'globe',
      href: gated('/dashboard'),
      figure: count(stats?.banglaOrgans, 'home.body.bangla_count'),
      detail: null,
      badge: null,
    },
  ]
})

const FEATURES = [
  { key: 'explore', icon: 'cube' },
  { key: 'atlas', icon: 'body' },
  { key: 'tutor', icon: 'bot' },
  { key: 'exams', icon: 'shield-check' },
  { key: 'flashcards', icon: 'cards' },
  { key: 'progress', icon: 'trophy' },
] as const

const JOURNEY = [
  { key: 'explore', icon: 'compass' },
  { key: 'learn', icon: 'book-open' },
  { key: 'practice', icon: 'target' },
  { key: 'exam', icon: 'graduation-cap' },
  { key: 'master', icon: 'award' },
] as const

/** Organ tiles below the fold link into Explore once signed in. */
function organHref(slug: string): string {
  return gated(`/explore/${slug}`)
}
</script>

<template>
  <Head :title="t('home.meta_title')" />

  <div class="space-y-20 sm:space-y-28">
    <!-- Hero -->
    <section
      aria-labelledby="home-hero-title"
      class="grid items-center gap-10 pt-2 sm:pt-6 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)] lg:gap-14"
    >
      <div class="atelier-rise-in max-w-2xl">
        <SectionLabel dot-color="var(--color-accent)">{{ t('home.hero.eyebrow') }}</SectionLabel>

        <h1
          id="home-hero-title"
          class="mt-4 font-display text-[2.5rem] leading-[1.04] font-semibold tracking-[-0.02em] sm:text-[3.5rem] lg:text-[4rem]"
        >
          {{ t('home.hero.title_lead') }}
          <em class="font-medium text-[var(--color-accent-strong)] italic">{{
            t('home.hero.title_emphasis')
          }}</em>
        </h1>

        <p class="mt-4 font-body text-[1.25rem] text-[var(--color-ink-soft)] italic">
          {{ t('home.hero.tagline') }}
        </p>

        <p class="mt-5 max-w-xl text-[1.0625rem] leading-relaxed text-[var(--color-ink-soft)]">
          {{ t('home.hero.lead') }}
        </p>

        <div class="mt-8 flex flex-wrap items-center gap-3">
          <template v-if="isSignedIn">
            <UiButton href="/dashboard" size="lg" icon-right="arrow-right">
              {{ t('home.hero.continue') }}
            </UiButton>
            <UiButton href="/atlas" size="lg" variant="secondary" icon="body">
              {{ t('home.hero.open_atlas') }}
            </UiButton>
          </template>
          <template v-else>
            <UiButton href="/register" size="lg" icon-right="arrow-right">
              {{ t('home.hero.start_free') }}
            </UiButton>
            <UiButton href="/login" size="lg" variant="secondary">{{
              t('home.hero.log_in')
            }}</UiButton>
          </template>
        </div>

        <p
          class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 text-ui text-[var(--color-ink-muted)]"
        >
          <span v-if="isSignedIn && firstName" class="inline-flex items-center gap-1.5">
            <Icon name="sparkles" class="size-4 text-[var(--color-accent-strong)]" />
            {{ t('home.hero.welcome_back', { name: firstName }) }}
          </span>
          <template v-else>
            <span class="inline-flex items-center gap-1.5">
              <Icon name="check-circle" class="size-4 text-[var(--color-success-ink)]" />
              {{ t('home.hero.free') }}
            </span>
            <span class="inline-flex items-center gap-1.5">
              <Icon name="check-circle" class="size-4 text-[var(--color-success-ink)]" />
              {{ t('home.hero.ages') }}
            </span>
            <span class="inline-flex items-center gap-1.5">
              <Icon name="check-circle" class="size-4 text-[var(--color-success-ink)]" />
              {{ t('home.hero.browser') }}
            </span>
            <span class="inline-flex items-center gap-1.5">
              <Icon name="check-circle" class="size-4 text-[var(--color-success-ink)]" />
              {{ t('home.hero.bilingual') }}
            </span>
          </template>
        </p>
      </div>

      <!-- Collage: decorative, so hidden from assistive tech. -->
      <div
        class="home-stage relative mx-auto aspect-square w-full max-w-[34rem]"
        aria-hidden="true"
        data-testid="home-collage"
        @pointermove="onStageMove"
        @pointerleave="onStageLeave"
      >
        <div
          class="absolute inset-[8%] rounded-full bg-[radial-gradient(circle_at_50%_45%,var(--color-accent-soft),transparent_68%)]"
        />
        <div
          class="absolute inset-[16%] rounded-full border border-dashed border-[var(--color-hairline)]"
        />

        <div
          v-for="(tile, index) in collage"
          :key="tile.key"
          class="home-tile absolute transition-transform duration-[var(--duration-slow)] ease-[var(--ease-atelier)]"
          :style="tileStyle(index)"
        >
          <div class="home-float">
            <div
              class="aspect-square overflow-hidden rounded-[28%] border border-[var(--color-hairline)] bg-[var(--color-surface)] p-[8%] shadow-[var(--shadow-lift)]"
            >
              <img
                v-if="!failed.has(tile.key)"
                :src="tile.src"
                alt=""
                class="size-full object-contain"
                loading="lazy"
                decoding="async"
                @error="onTileError(tile.key)"
              />
              <div
                v-else
                class="size-full rounded-full opacity-70"
                :style="{ backgroundColor: tile.accent }"
              />
            </div>
          </div>
        </div>

        <div
          class="home-float absolute bottom-[10%] left-[34%] hidden items-center gap-2 rounded-full border border-[var(--color-hairline)] bg-[var(--color-surface)] px-3 py-1.5 text-[0.8125rem] font-medium shadow-card sm:flex"
          style="--float-delay: -1.2s"
        >
          <span class="size-2 rounded-full bg-[var(--color-hotspot)]" />
          {{ t('home.hero.chip_structure') }}
        </div>

        <!-- A real count from the lead organ, not an invented score. -->
        <div
          v-if="leadOrganChip"
          class="home-float absolute top-[30%] right-0 hidden rounded-tile border border-[var(--color-hairline)] bg-[var(--color-surface)] px-3 py-2 shadow-card md:block"
          style="--float-delay: -3.4s"
          data-testid="home-lead-chip"
        >
          <p class="text-label uppercase text-[var(--color-ink-soft)]">{{ leadOrganChip.name }}</p>
          <p class="font-display text-[1.25rem] leading-tight font-semibold">
            {{ t('home.hero.chip_structures', { count: leadOrganChip.count }) }}
          </p>
        </div>
      </div>
    </section>

    <!-- Stats strip -->
    <section v-if="statItems.length > 0" :aria-label="t('home.stats.label')">
      <UiCard padding="lg">
        <dl class="grid grid-cols-2 gap-x-6 gap-y-8 lg:grid-cols-4">
          <div v-for="item in statItems" :key="item.key">
            <dt class="sr-only">{{ item.label }}</dt>
            <dd>
              <UiStat :label="item.label" :value="item.value" :icon="item.icon" :hint="item.hint" />
            </dd>
          </div>
        </dl>
      </UiCard>
    </section>

    <!-- The whole body (handover 19) -->
    <section aria-labelledby="home-body-title" data-testid="home-body">
      <div class="max-w-2xl">
        <SectionLabel dot-color="var(--color-accent)">{{ t('home.body.eyebrow') }}</SectionLabel>
        <h2
          id="home-body-title"
          class="mt-3 font-display text-[2rem] leading-tight font-semibold tracking-[-0.015em] sm:text-[2.5rem]"
        >
          {{ t('home.body.title') }}
        </h2>
        <p class="mt-3 text-[1.0625rem] text-[var(--color-ink-soft)]">
          {{ t('home.body.lead') }}
        </p>
      </div>

      <ul class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-6 lg:gap-5">
        <li
          v-for="(card, index) in capabilities"
          :key="card.key"
          :class="index < 2 ? 'lg:col-span-3' : 'lg:col-span-2'"
        >
          <Link
            :href="card.href"
            class="group atelier-card-interactive flex h-full flex-col gap-4 p-6 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)]"
            :data-testid="`home-capability-${card.key}`"
          >
            <div class="flex items-start justify-between gap-3">
              <span
                class="flex size-12 shrink-0 items-center justify-center rounded-tile bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]"
                aria-hidden="true"
              >
                <Icon :name="card.icon" class="size-6" />
              </span>
              <UiBadge v-if="card.badge" size="sm" tone="accent">{{ card.badge }}</UiBadge>
            </div>
            <div class="min-w-0 flex-1">
              <h3 class="font-display text-[1.375rem] leading-snug font-semibold">
                {{ t(`home.body.${card.key}_title`) }}
              </h3>
              <p
                v-if="card.figure"
                class="mt-1 text-ui font-semibold text-[var(--color-accent-ink)]"
                :data-testid="`home-capability-${card.key}-figure`"
              >
                {{ card.figure }}
                <span v-if="card.detail" class="font-normal text-[var(--color-ink-muted)]">
                  · {{ card.detail }}
                </span>
              </p>
              <p v-else-if="card.detail" class="mt-1 text-ui text-[var(--color-ink-muted)]">
                {{ card.detail }}
              </p>
              <p class="mt-2 text-ui leading-relaxed text-[var(--color-ink-soft)]">
                {{ t(`home.body.${card.key}_body`) }}
              </p>
            </div>
            <span
              class="inline-flex items-center gap-1.5 text-ui font-medium text-[var(--color-accent-ink)]"
              aria-hidden="true"
            >
              {{ t('home.body.open') }}
              <Icon
                name="arrow-right"
                class="size-4 transition-transform duration-[var(--duration-quick)] group-hover:translate-x-0.5 motion-reduce:transform-none"
              />
            </span>
          </Link>
        </li>
      </ul>
    </section>

    <!-- Features -->
    <section aria-labelledby="home-features-title">
      <div class="max-w-2xl">
        <SectionLabel>{{ t('home.features.eyebrow') }}</SectionLabel>
        <h2
          id="home-features-title"
          class="mt-3 font-display text-[2rem] leading-tight font-semibold tracking-[-0.015em] sm:text-[2.5rem]"
        >
          {{ t('home.features.title') }}
        </h2>
        <p class="mt-3 text-[1.0625rem] text-[var(--color-ink-soft)]">
          {{ t('home.features.lead') }}
        </p>
      </div>

      <ul class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-5">
        <li v-for="feature in FEATURES" :key="feature.key">
          <UiCard padding="lg" interactive class="h-full">
            <div class="flex items-start justify-between gap-3">
              <span
                class="flex size-12 items-center justify-center rounded-tile bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]"
                aria-hidden="true"
              >
                <Icon :name="feature.icon" class="size-6" />
              </span>
              <UiBadge size="sm">{{ t(`home.features.${feature.key}_tag`) }}</UiBadge>
            </div>
            <h3 class="mt-5 font-display text-[1.375rem] leading-snug font-semibold">
              {{ t(`home.features.${feature.key}_title`) }}
            </h3>
            <p class="mt-2 text-ui leading-relaxed text-[var(--color-ink-soft)]">
              {{ t(`home.features.${feature.key}_body`) }}
            </p>
          </UiCard>
        </li>
      </ul>
    </section>

    <!-- Organ strip -->
    <section v-if="organs.length > 0" aria-labelledby="home-organs-title">
      <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
          <SectionLabel>{{ t('home.organs.eyebrow') }}</SectionLabel>
          <h2
            id="home-organs-title"
            class="mt-3 font-display text-[2rem] leading-tight font-semibold tracking-[-0.015em]"
          >
            {{ t('home.organs.title', { count: organs.length }) }}
          </h2>
        </div>
      </div>

      <ul class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <li v-for="organ in organs" :key="organ.slug">
          <Link
            :href="organHref(organ.slug)"
            class="group atelier-card-interactive flex h-full flex-col items-center gap-2 p-4 text-center focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)]"
          >
            <span
              class="flex aspect-square w-full max-w-[7.5rem] items-center justify-center rounded-full bg-[var(--color-surface-sunk)]"
            >
              <img
                v-if="!failed.has(organ.slug)"
                :src="organ.thumbnailUrl ?? `/images/organs/${organ.slug}.webp`"
                alt=""
                class="size-[82%] object-contain transition-transform duration-[var(--duration-base)] group-hover:scale-105 motion-reduce:transform-none"
                loading="lazy"
                decoding="async"
                @error="onTileError(organ.slug)"
              />
              <span
                v-else
                class="size-1/2 rounded-full"
                :style="{ backgroundColor: organ.accentColor }"
              />
            </span>
            <span class="font-display text-[1.0625rem] font-semibold">{{ organ.name }}</span>
            <span v-if="organ.bodySystem" class="text-[0.75rem] text-[var(--color-ink-muted)]">
              {{ organ.bodySystem.name }}
            </span>
          </Link>
        </li>
      </ul>
    </section>

    <!-- Journey -->
    <section aria-labelledby="home-journey-title">
      <div class="mx-auto max-w-2xl text-center">
        <SectionLabel class="justify-center">{{ t('home.journey.eyebrow') }}</SectionLabel>
        <h2
          id="home-journey-title"
          class="mt-3 font-display text-[2rem] leading-tight font-semibold tracking-[-0.015em] sm:text-[2.5rem]"
        >
          {{ t('home.journey.title_lead') }}
          <em class="italic">{{ t('home.journey.title_emphasis') }}</em>
        </h2>
      </div>

      <ol class="relative mt-12 grid gap-8 lg:grid-cols-5 lg:gap-4">
        <!-- The connecting rule: vertical on phones, horizontal from lg. -->
        <span
          class="absolute top-6 bottom-6 left-6 w-px bg-[var(--color-hairline)] lg:top-6 lg:right-[10%] lg:bottom-auto lg:left-[10%] lg:h-px lg:w-auto"
          aria-hidden="true"
        />
        <li
          v-for="(step, index) in JOURNEY"
          :key="step.key"
          class="relative flex items-start gap-4 lg:flex-col lg:items-center lg:text-center"
        >
          <span
            class="relative z-10 flex size-12 shrink-0 items-center justify-center rounded-full border border-[var(--color-hairline)] bg-[var(--color-surface)] text-[var(--color-accent-strong)] shadow-card"
            aria-hidden="true"
          >
            <Icon :name="step.icon" class="size-5" />
          </span>
          <div>
            <p class="text-label uppercase text-[var(--color-ink-muted)]">
              {{ t('home.journey.step', { number: index + 1 }) }}
            </p>
            <h3 class="mt-1 font-display text-[1.25rem] font-semibold">
              {{ t(`home.journey.${step.key}_title`) }}
            </h3>
            <p class="mt-1 text-ui text-[var(--color-ink-soft)]">
              {{ t(`home.journey.${step.key}_body`) }}
            </p>
          </div>
        </li>
      </ol>
    </section>

    <!-- Closing band -->
    <section aria-labelledby="home-cta-title">
      <UiCard tone="accent" padding="lg" class="overflow-hidden">
        <div class="flex flex-col items-start gap-6 md:flex-row md:items-center md:justify-between">
          <div class="max-w-xl">
            <h2
              id="home-cta-title"
              class="font-display text-[1.75rem] leading-tight font-semibold sm:text-[2.125rem]"
            >
              {{ isSignedIn ? t('home.cta.signed_in_title') : t('home.cta.guest_title') }}
            </h2>
            <p class="mt-2 text-[var(--color-ink-soft)]">
              {{ isSignedIn ? t('home.cta.signed_in_body') : t('home.cta.guest_body') }}
            </p>
          </div>
          <div class="flex flex-wrap gap-3">
            <UiButton v-if="isSignedIn" href="/dashboard" size="lg" icon-right="arrow-right">
              {{ t('home.hero.continue') }}
            </UiButton>
            <UiButton v-else href="/register" size="lg" icon-right="arrow-right">
              {{ t('home.hero.start_free') }}
            </UiButton>
          </div>
        </div>
      </UiCard>
    </section>
  </div>
</template>

<style scoped>
.home-float {
  animation: home-float 7s var(--ease-atelier) infinite alternate;
  animation-delay: var(--float-delay, 0s);
}

@keyframes home-float {
  from {
    transform: translate3d(0, -6px, 0) rotate(-1.5deg);
  }
  to {
    transform: translate3d(0, 8px, 0) rotate(1.5deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .home-float {
    animation: none;
  }

  .home-tile {
    transition: none;
  }
}
</style>
