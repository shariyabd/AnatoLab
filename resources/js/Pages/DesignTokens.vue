<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { ICON_NAMES } from '@/Components/Atelier/iconPaths'
import {
  UiBadge,
  UiButton,
  UiCard,
  UiEmptyState,
  UiInput,
  UiModal,
  UiPageHeader,
  UiProgressRing,
  UiSegmented,
  UiSelect,
  UiSkeleton,
  UiStat,
  UiSwitch,
  UiTabs,
  UiTextarea,
  UiTooltip,
  type UiButtonVariant,
  type UiTone,
} from '@/Components/Ui'
import { SOUND_CUES } from '@/lib/sound'
import { useSound } from '@/composables/useSound'
import { useI18n } from '@/i18n'
import { AA_TEXT, contrastRatioOf } from '@/design/contrast'
import {
  ATELIER_COLOR_GROUPS,
  ATELIER_CONTRAST_PAIRINGS,
  ATELIER_TYPE_STEPS,
} from '@/design/palette'

/**
 * The atelier design tokens — handover 15 Phase 0.
 *
 * The review surface for every later phase of the visual language: every
 * colour, type step, radius, shadow and component state on one page, so a
 * change to theme.css can be looked at rather than imagined.
 *
 * Two things it deliberately does not do:
 *
 * - **It holds no values.** Every swatch, every ratio and every sample reads
 *   what the browser actually resolved for the token. A page that restated the
 *   palette would eventually disagree with it, and it is the page a reviewer
 *   would believe.
 * - **It renders no live data.** No organ, no structure, no request. It is a
 *   specification sheet, which is why it takes no props and needs no login.
 *
 * The buttons and rows below are inert samples. They are real elements rather
 * than pictures of elements so that hover and focus can be reviewed too — the
 * focus ring in particular is load-bearing for the 3D layer's keyboard path
 * (docs/engineering.md §4) and cannot be judged from a screenshot.
 *
 * Handover 19: the page's own copy is the `design.*` catalog. Token names,
 * file paths and the palette's data (resources/js/design/palette.ts) are code
 * and stay as written.
 */
const { t, n } = useI18n()

type RichPart = { readonly text: string; readonly code: boolean }

/** A catalog sentence whose `{name}` slots are code: split so they render in <code>. */
function rich(key: string, codes: Readonly<Record<string, string>>): readonly RichPart[] {
  return t(key)
    .split(/(\{\w+\})/)
    .filter((piece) => piece !== '')
    .map((piece) => {
      const name = /^\{(\w+)\}$/.exec(piece)?.[1]
      const code = name === undefined ? undefined : codes[name]

      return code === undefined ? { text: piece, code: false } : { text: code, code: true }
    })
}

function ratio(value: number, digits: number): string {
  return `${n(value, { minimumFractionDigits: digits, maximumFractionDigits: digits })}:${n(1)}`
}

const resolved = ref<Record<string, string>>({})

function readResolvedTokens(): void {
  const styles = getComputedStyle(document.documentElement)
  const values: Record<string, string> = {}

  for (const group of ATELIER_COLOR_GROUPS) {
    for (const entry of group.tokens) {
      values[entry.name] = styles.getPropertyValue(`--${entry.name}`).trim()
    }
  }

  resolved.value = values
}

onMounted(readResolvedTokens)

interface ContrastRow {
  readonly usage: string
  readonly foreground: string
  readonly background: string
  readonly threshold: number
  readonly ratio: number | null
  readonly passes: boolean
}

const contrastRows = computed<ContrastRow[]>(() =>
  ATELIER_CONTRAST_PAIRINGS.map((pairing) => {
    const ratio = contrastRatioOf(
      resolved.value[pairing.foreground] ?? '',
      resolved.value[pairing.background] ?? '',
    )

    return {
      usage: pairing.usage,
      foreground: pairing.foreground,
      background: pairing.background,
      threshold: pairing.threshold,
      ratio,
      passes: ratio !== null && ratio >= pairing.threshold,
    }
  }),
)

/*
 | Primitives (handover 18, C7). Local state only, so every control below is
 | live — hover, press, focus, keyboard — without touching any data.
 */
const BUTTON_VARIANTS: readonly UiButtonVariant[] = [
  'primary',
  'secondary',
  'soft',
  'ghost',
  'danger',
]
const TONES: readonly UiTone[] = ['neutral', 'accent', 'success', 'warning', 'danger', 'info']

const sampleName = ref('')
const sampleOrgan = ref<string | number | null>(null)
const sampleNote = ref('')
const sampleTimed = ref(true)
const sampleProctored = ref(false)
const sampleMode = ref<'practice' | 'exam'>('practice')
const sampleAxis = ref<'x' | 'y' | 'z'>('y')
const sampleTab = ref('overview')
const modalOpen = ref(false)
const ringValue = ref(72)

const { play, muted, toggleMute } = useSound()

const failingCount = computed(() => contrastRows.value.filter((row) => !row.passes).length)

const faceClass: Record<string, string> = {
  display: 'font-display',
  body: 'font-body',
  ui: 'font-ui',
}

/** Only the label step is uppercased; the rest are set as written. */
const stepClass: Record<string, string> = {
  'text-display': 'text-display',
  'text-title': 'text-title',
  'text-subtitle': 'text-subtitle italic',
  'text-body': 'text-body',
  'text-ui': 'text-ui',
  'text-label': 'text-label uppercase',
}
</script>

<template>
  <Head :title="t('design.meta_title')" />

  <!--
    No <main> and no landmark of its own: AppLayout already provides both, and a
    second element carrying id="main-content" would take the skip link to the
    wrong one.
  -->
  <div class="rounded-card bg-[var(--color-paper)] text-[var(--color-ink)]">
    <div class="mx-auto max-w-4xl px-6 py-14">
      <header class="max-w-2xl">
        <SectionLabel tag="p">{{ t('design.eyebrow') }}</SectionLabel>

        <h1 class="mt-4 font-display text-display">{{ t('design.title') }}</h1>

        <p class="mt-4 font-body text-body text-[var(--color-ink-soft)]">
          <template
            v-for="(part, index) in rich('design.lead', { file: 'resources/css/theme.css' })"
            :key="index"
          >
            <code v-if="part.code" class="font-mono text-[0.9em]">{{ part.text }}</code>
            <template v-else>{{ part.text }}</template>
          </template>
        </p>
      </header>

      <!-- Typography -->
      <section class="mt-16" aria-labelledby="type-heading">
        <SectionLabel tag="h2" id="type-heading">{{ t('design.type.title') }}</SectionLabel>

        <p class="mt-3 max-w-2xl font-body text-body text-[var(--color-ink-soft)]">
          {{ t('design.type.lead') }}
        </p>

        <dl class="mt-8 divide-y divide-[var(--color-hairline)]">
          <div
            v-for="step in ATELIER_TYPE_STEPS"
            :key="step.token"
            class="grid gap-4 py-6 sm:grid-cols-[13rem_1fr]"
          >
            <dt>
              <SectionLabel>{{ step.name }}</SectionLabel>
              <p class="mt-1 font-mono text-xs text-[var(--color-ink-muted)]">{{ step.spec }}</p>
              <p class="mt-1 text-ui text-[var(--color-ink-muted)]">{{ step.role }}</p>
            </dt>

            <dd :class="[faceClass[step.face], stepClass[step.token]]">
              {{ step.sample }}
            </dd>
          </div>
        </dl>
      </section>

      <!-- Colour -->
      <section class="mt-16" aria-labelledby="colour-heading">
        <SectionLabel tag="h2" id="colour-heading">{{ t('design.colour.title') }}</SectionLabel>

        <div v-for="group in ATELIER_COLOR_GROUPS" :key="group.title" class="mt-8">
          <h3 class="font-display text-title">{{ group.title }}</h3>

          <p class="mt-1 max-w-2xl font-body text-body text-[var(--color-ink-soft)]">
            {{ group.note }}
          </p>

          <ul class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <li
              v-for="entry in group.tokens"
              :key="entry.name"
              class="flex items-center gap-4 rounded-tile bg-[var(--color-surface)] p-3 shadow-card"
            >
              <span
                class="size-12 shrink-0 rounded-tile border border-[var(--color-hairline)]"
                :style="{ backgroundColor: `var(--${entry.name})` }"
                aria-hidden="true"
              />

              <span class="min-w-0">
                <span class="block font-mono text-xs text-[var(--color-ink)]"
                  >--{{ entry.name }}</span
                >
                <span class="block font-mono text-xs uppercase text-[var(--color-ink-muted)]">
                  {{ resolved[entry.name] || '—' }}
                </span>
                <span class="mt-1 block text-ui text-[var(--color-ink-soft)]">{{
                  entry.role
                }}</span>
              </span>
            </li>
          </ul>
        </div>
      </section>

      <!-- Contrast -->
      <section class="mt-16" aria-labelledby="contrast-heading">
        <SectionLabel tag="h2" id="contrast-heading">{{ t('design.contrast.title') }}</SectionLabel>

        <p class="mt-3 max-w-2xl font-body text-body text-[var(--color-ink-soft)]">
          <template
            v-for="(part, index) in rich('design.contrast.lead', {
              file: 'theme.contrast.test.ts',
            })"
            :key="index"
          >
            <code v-if="part.code" class="font-mono text-[0.9em]">{{ part.text }}</code>
            <template v-else>{{ part.text }}</template>
          </template>
        </p>

        <p class="mt-4 text-ui" :class="failingCount === 0 ? 'text-[var(--color-ink)]' : ''">
          {{
            t('design.contrast.summary', {
              passing: contrastRows.length - failingCount,
              total: contrastRows.length,
            })
          }}
        </p>

        <div class="mt-5 overflow-x-auto">
          <table class="w-full border-collapse text-left text-ui">
            <thead>
              <tr class="border-b border-[var(--color-hairline-strong)]">
                <th scope="col" class="py-2 pr-4 font-medium">{{ t('design.contrast.used') }}</th>
                <th scope="col" class="py-2 pr-4 font-medium">
                  {{ t('design.contrast.pairing') }}
                </th>
                <th scope="col" class="py-2 pr-4 font-medium">{{ t('design.contrast.needs') }}</th>
                <th scope="col" class="py-2 pr-4 font-medium">
                  {{ t('design.contrast.measured') }}
                </th>
                <th scope="col" class="py-2 font-medium">{{ t('design.contrast.sample') }}</th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="row in contrastRows"
                :key="`${row.foreground}-${row.background}`"
                class="border-b border-[var(--color-hairline)]"
              >
                <td class="py-2 pr-4">{{ row.usage }}</td>
                <td class="py-2 pr-4 font-mono text-xs text-[var(--color-ink-muted)]">
                  {{
                    t('design.contrast.on', {
                      foreground: row.foreground,
                      background: row.background,
                    })
                  }}
                </td>
                <td class="py-2 pr-4 tabular-nums">{{ ratio(row.threshold, 1) }}</td>
                <td class="py-2 pr-4 tabular-nums">
                  <span :class="row.passes ? '' : 'text-[var(--color-accent-ink)] font-semibold'">
                    {{ row.ratio === null ? '—' : ratio(row.ratio, 2) }}
                  </span>
                  <span class="ml-2 text-xs text-[var(--color-ink-muted)]">
                    {{ row.passes ? t('design.contrast.pass') : t('design.contrast.fail') }}
                  </span>
                </td>
                <td
                  class="py-2"
                  :style="{
                    backgroundColor: `var(--${row.background})`,
                    color: `var(--${row.foreground})`,
                  }"
                >
                  <span class="px-2">{{
                    row.threshold === AA_TEXT ? t('design.contrast.sample_text') : '▬▬▬'
                  }}</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Form -->
      <section class="mt-16" aria-labelledby="form-heading">
        <SectionLabel tag="h2" id="form-heading">{{ t('design.form.title') }}</SectionLabel>

        <p class="mt-3 max-w-2xl font-body text-body text-[var(--color-ink-soft)]">
          {{ t('design.form.lead') }}
        </p>

        <ul class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
          <li class="rounded-card bg-[var(--color-surface)] p-5 shadow-card">
            <SectionLabel>{{ t('design.form.card') }}</SectionLabel>
            <p class="mt-2 font-mono text-xs text-[var(--color-ink-muted)]">--radius-card</p>
            <p class="font-mono text-xs text-[var(--color-ink-muted)]">--shadow-card</p>
          </li>

          <li class="rounded-tile bg-[var(--color-surface)] p-5 shadow-card">
            <SectionLabel>{{ t('design.form.tile') }}</SectionLabel>
            <p class="mt-2 font-mono text-xs text-[var(--color-ink-muted)]">--radius-tile</p>
            <p class="font-mono text-xs text-[var(--color-ink-muted)]">--shadow-card</p>
          </li>

          <li class="rounded-card bg-[var(--color-surface)] p-5 shadow-rail">
            <SectionLabel>{{ t('design.form.rail') }}</SectionLabel>
            <p class="mt-2 font-mono text-xs text-[var(--color-ink-muted)]">--shadow-rail</p>
            <p class="text-ui text-[var(--color-ink-soft)]">{{ t('design.form.rail_note') }}</p>
          </li>

          <li class="rounded-card bg-[var(--color-surface-sunk)] p-5">
            <SectionLabel>{{ t('design.form.sunk') }}</SectionLabel>
            <p class="mt-2 font-mono text-xs text-[var(--color-ink-muted)]">--color-surface-sunk</p>
            <p class="text-ui text-[var(--color-ink-soft)]">{{ t('design.form.sunk_note') }}</p>
          </li>
        </ul>
      </section>

      <!-- Component states -->
      <section class="mt-16" aria-labelledby="states-heading">
        <SectionLabel tag="h2" id="states-heading">{{ t('design.states.title') }}</SectionLabel>

        <p class="mt-3 max-w-2xl font-body text-body text-[var(--color-ink-soft)]">
          {{ t('design.states.lead') }}
        </p>

        <div class="mt-8 grid gap-6 lg:grid-cols-2">
          <!-- The label motif -->
          <article class="rounded-card bg-[var(--color-surface)] p-6 shadow-card">
            <h3 class="font-display text-title">{{ t('design.states.label_title') }}</h3>

            <p class="mt-2 font-body text-body text-[var(--color-ink-soft)]">
              {{ t('design.states.label_lead') }}
            </p>

            <div class="mt-5 space-y-3">
              <SectionLabel>{{ t('design.states.label_library') }}</SectionLabel>
              <SectionLabel>{{ t('design.states.label_facts') }}</SectionLabel>
              <SectionLabel dot-color="var(--color-accent)">{{
                t('design.states.label_heart')
              }}</SectionLabel>
              <SectionLabel>{{ t('design.states.label_specimen') }}</SectionLabel>
            </div>
          </article>

          <!-- Buttons -->
          <article class="rounded-card bg-[var(--color-surface)] p-6 shadow-card">
            <h3 class="font-display text-title">{{ t('design.states.actions_title') }}</h3>

            <p class="mt-2 font-body text-body text-[var(--color-ink-soft)]">
              <template
                v-for="(part, index) in rich('design.states.actions_lead', {
                  ink: '--color-ink',
                  accent: '--color-accent',
                  strong: '--color-accent-strong',
                })"
                :key="index"
              >
                <code v-if="part.code" class="font-mono text-[0.9em]">{{ part.text }}</code>
                <template v-else>{{ part.text }}</template>
              </template>
            </p>

            <div class="mt-5 space-y-3">
              <button
                type="button"
                class="w-full rounded-tile bg-[var(--color-accent)] px-4 py-2.5 text-ui font-medium text-[var(--color-ink)] transition-opacity hover:opacity-90"
              >
                {{ t('design.states.view_lesson') }}
              </button>

              <div class="grid grid-cols-2 gap-3">
                <button
                  type="button"
                  class="rounded-tile border border-[var(--color-hairline-strong)] px-4 py-2.5 text-ui font-medium transition-colors hover:bg-[var(--color-surface-sunk)]"
                >
                  {{ t('design.states.animate') }}
                </button>
                <button
                  type="button"
                  class="rounded-tile border border-[var(--color-hairline-strong)] px-4 py-2.5 text-ui font-medium transition-colors hover:bg-[var(--color-surface-sunk)]"
                >
                  {{ t('design.states.quiz') }}
                </button>
              </div>

              <button
                type="button"
                class="w-full rounded-tile border border-[var(--color-hairline-strong)] px-4 py-2.5 text-ui font-medium transition-colors hover:bg-[var(--color-surface-sunk)]"
              >
                {{ t('design.states.compare') }}
              </button>
            </div>
          </article>

          <!-- Navigation and search -->
          <article class="rounded-card bg-[var(--color-surface)] p-6 shadow-card">
            <h3 class="font-display text-title">{{ t('design.states.shell_title') }}</h3>

            <div class="mt-5 flex flex-wrap items-baseline gap-3">
              <span class="font-display text-title">AnatoLab</span>
              <span class="font-body text-subtitle italic text-[var(--color-ink-muted)]">
                {{ t('design.states.shell_tagline') }}
              </span>
            </div>

            <ul class="mt-5 flex flex-wrap items-center gap-1">
              <li>
                <span
                  class="block rounded-full bg-[var(--color-accent-soft)] px-3.5 py-1.5 text-ui font-medium text-[var(--color-accent-ink)]"
                  >{{ t('design.states.nav_explore') }}</span
                >
              </li>
              <li>
                <span
                  class="block rounded-full px-3.5 py-1.5 text-ui text-[var(--color-ink-soft)]"
                  >{{ t('design.states.nav_lessons') }}</span
                >
              </li>
              <li>
                <span
                  class="block rounded-full px-3.5 py-1.5 text-ui text-[var(--color-ink-soft)]"
                  >{{ t('design.states.nav_missions') }}</span
                >
              </li>
            </ul>

            <p
              class="mt-5 rounded-full border border-[var(--color-hairline-strong)] bg-[var(--color-surface-sunk)] px-4 py-2 text-ui text-[var(--color-ink-muted)]"
            >
              {{ t('design.states.search') }}
            </p>
          </article>

          <!-- Library rows -->
          <article class="rounded-card bg-[var(--color-surface)] p-6 shadow-card">
            <h3 class="font-display text-title">{{ t('design.states.row_title') }}</h3>

            <p class="mt-2 font-body text-body text-[var(--color-ink-soft)]">
              {{ t('design.states.row_lead') }}
            </p>

            <ul class="mt-5 space-y-1">
              <li
                class="flex items-center gap-3 rounded-tile border border-[color-mix(in_srgb,var(--color-accent)_30%,transparent)] bg-[var(--color-accent-soft)] p-2"
              >
                <span
                  class="size-11 shrink-0 rounded-tile bg-[var(--color-surface-sunk)]"
                  aria-hidden="true"
                />
                <span>
                  <span class="block font-display text-[1.0625rem] leading-tight">{{
                    t('design.states.row_heart')
                  }}</span>
                  <span class="block text-xs text-[var(--color-ink-muted)]">{{
                    t('design.states.row_cardio')
                  }}</span>
                </span>
              </li>

              <li class="flex items-center gap-3 rounded-tile p-2 hover:bg-[var(--color-paper)]">
                <span
                  class="size-11 shrink-0 rounded-tile bg-[var(--color-surface-sunk)]"
                  aria-hidden="true"
                />
                <span>
                  <span class="block font-display text-[1.0625rem] leading-tight">{{
                    t('design.states.row_lungs')
                  }}</span>
                  <span class="block text-xs text-[var(--color-ink-muted)]">{{
                    t('design.states.row_resp')
                  }}</span>
                </span>
              </li>

              <li class="flex items-center gap-3 rounded-tile p-2 opacity-60">
                <span
                  class="size-11 shrink-0 rounded-tile bg-[var(--color-surface-sunk)]"
                  aria-hidden="true"
                />
                <span>
                  <span class="block font-display text-[1.0625rem] leading-tight">{{
                    t('design.states.row_skeletal')
                  }}</span>
                  <span class="block text-xs text-[var(--color-ink-muted)]">{{
                    t('design.states.row_soon')
                  }}</span>
                </span>
              </li>
            </ul>
          </article>

          <!-- Canvas overlays -->
          <article class="rounded-card bg-[var(--color-surface)] p-6 shadow-card">
            <h3 class="font-display text-title">{{ t('design.states.overlay_title') }}</h3>

            <div
              class="relative mt-5 h-56 overflow-hidden rounded-tile bg-[var(--color-surface-sunk)]"
            >
              <p
                class="absolute right-3 top-3 max-w-[15rem] rotate-[0.6deg] rounded-tile border border-[var(--color-note-edge)] bg-[var(--color-note)] px-3 py-2 font-body text-[0.8125rem] leading-snug shadow-card"
              >
                {{ t('design.states.overlay_note') }}
              </p>

              <SectionLabel class="absolute bottom-3 left-3">{{
                t('design.states.label_specimen')
              }}</SectionLabel>

              <div class="absolute left-1/2 top-1/2 flex -translate-x-1/2 -translate-y-1/2 gap-6">
                <span class="flex flex-col items-center gap-2">
                  <span
                    class="size-3.5 rounded-full bg-[var(--color-hotspot)] ring-2 ring-[var(--color-surface)] shadow-card"
                    aria-hidden="true"
                  />
                  <span class="text-xs text-[var(--color-ink-muted)]">{{
                    t('design.states.marker_resting')
                  }}</span>
                </span>

                <span class="flex flex-col items-center gap-2">
                  <span
                    class="size-4 rounded-full bg-[var(--color-hotspot-live)] ring-[3px] ring-[var(--color-surface)] shadow-card"
                    aria-hidden="true"
                  />
                  <span class="text-xs text-[var(--color-ink-muted)]">{{
                    t('design.states.marker_active')
                  }}</span>
                </span>

                <span class="flex flex-col items-center gap-2">
                  <span
                    class="size-3.5 rounded-full bg-[var(--color-hotspot)] opacity-30 ring-2 ring-[var(--color-surface)]"
                    aria-hidden="true"
                  />
                  <span class="text-xs text-[var(--color-ink-muted)]">{{
                    t('design.states.marker_occluded')
                  }}</span>
                </span>
              </div>
            </div>
          </article>

          <!-- Callout -->
          <article class="rounded-card bg-[var(--color-surface)] p-6 shadow-card">
            <h3 class="font-display text-title">{{ t('design.states.callout_title') }}</h3>

            <div class="mt-5 rounded-card bg-[var(--color-surface)] p-4 shadow-card">
              <div class="flex items-start gap-2">
                <span
                  class="mt-1.5 size-2.5 shrink-0 rounded-full bg-[var(--color-hotspot-live)]"
                  aria-hidden="true"
                />
                <p class="flex-1 font-display text-[1.125rem] leading-tight">
                  {{ t('design.states.callout_name') }}
                </p>
                <span class="text-ui text-[var(--color-ink-muted)]" aria-hidden="true">✕</span>
              </div>

              <p
                class="mt-2 font-body text-[0.9375rem] leading-relaxed text-[var(--color-ink-soft)]"
              >
                {{ t('design.states.callout_body') }}
              </p>
            </div>

            <p class="mt-5 font-body text-body text-[var(--color-ink-soft)]">
              {{ t('design.states.focus_note') }}
            </p>
          </article>
        </div>
      </section>

      <!-- Primitives — handover 18 (C7) -->
      <section class="mt-16" aria-labelledby="primitives-heading">
        <SectionLabel tag="h2" id="primitives-heading">{{
          t('design.primitives.title')
        }}</SectionLabel>

        <p class="mt-3 max-w-2xl font-body text-body text-[var(--color-ink-soft)]">
          <template
            v-for="(part, index) in rich('design.primitives.lead', {
              folder: 'resources/js/Components/Ui',
            })"
            :key="index"
          >
            <code v-if="part.code" class="font-mono text-[0.9em]">{{ part.text }}</code>
            <template v-else>{{ part.text }}</template>
          </template>
        </p>

        <div class="mt-8 space-y-6">
          <!-- Page header -->
          <UiCard>
            <h3 class="mb-5 font-display text-title">UiPageHeader</h3>
            <UiPageHeader
              :eyebrow="t('design.primitives.header_eyebrow')"
              :title="t('design.primitives.header_title')"
              :lead="t('design.primitives.header_lead')"
              dot-color="var(--color-accent)"
              heading-tag="h3"
              class="!mb-0"
            >
              <template #actions>
                <UiButton variant="secondary" icon="history">{{
                  t('design.primitives.history')
                }}</UiButton>
                <UiButton icon="plus">{{ t('design.primitives.new_exam') }}</UiButton>
              </template>
            </UiPageHeader>
          </UiCard>

          <!-- Buttons -->
          <UiCard>
            <h3 class="font-display text-title">UiButton</h3>
            <div class="mt-5 space-y-4">
              <div
                v-for="variant in BUTTON_VARIANTS"
                :key="variant"
                class="flex flex-wrap items-center gap-3"
              >
                <span class="w-20 font-mono text-xs text-[var(--color-ink-muted)]">{{
                  variant
                }}</span>
                <UiButton :variant="variant" size="sm">{{ t('design.primitives.small') }}</UiButton>
                <UiButton :variant="variant" icon="play" sound="select">{{
                  t('design.primitives.medium')
                }}</UiButton>
                <UiButton :variant="variant" size="lg" icon-right="arrow-right">{{
                  t('design.primitives.large')
                }}</UiButton>
                <UiButton :variant="variant" loading>{{ t('design.primitives.saving') }}</UiButton>
                <UiButton :variant="variant" disabled>{{
                  t('design.primitives.disabled')
                }}</UiButton>
                <UiButton
                  :variant="variant"
                  icon="bookmark"
                  :aria-label="t('design.primitives.save_variant', { variant })"
                />
              </div>
            </div>
          </UiCard>

          <!-- Badges -->
          <UiCard>
            <h3 class="font-display text-title">UiBadge</h3>
            <div class="mt-5 flex flex-wrap items-center gap-2">
              <UiBadge v-for="tone in TONES" :key="tone" :tone="tone">{{ tone }}</UiBadge>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-2">
              <UiBadge tone="success" icon="check">{{ t('design.primitives.passed') }}</UiBadge>
              <UiBadge tone="danger" icon="x">{{ t('design.primitives.failed') }}</UiBadge>
              <UiBadge tone="warning" dot>{{ t('design.primitives.due_today') }}</UiBadge>
              <UiBadge tone="info" size="sm">{{ t('design.primitives.beta') }}</UiBadge>
            </div>
          </UiCard>

          <!-- Cards -->
          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <UiCard padding="sm">
              <SectionLabel>{{ t('design.primitives.surface') }}</SectionLabel>
              <p class="mt-2 text-ui text-[var(--color-ink-soft)]">
                {{ t('design.primitives.surface_note') }}
              </p>
            </UiCard>
            <UiCard padding="sm" interactive>
              <SectionLabel>{{ t('design.primitives.interactive') }}</SectionLabel>
              <p class="mt-2 text-ui text-[var(--color-ink-soft)]">
                {{ t('design.primitives.interactive_note') }}
              </p>
            </UiCard>
            <UiCard padding="sm" tone="accent">
              <SectionLabel>{{ t('design.primitives.accent') }}</SectionLabel>
              <p class="mt-2 text-ui text-[var(--color-ink-soft)]">
                {{ t('design.primitives.accent_note') }}
              </p>
            </UiCard>
            <UiCard padding="sm" tone="note">
              <SectionLabel>{{ t('design.primitives.note') }}</SectionLabel>
              <p class="mt-2 text-ui text-[var(--color-ink-soft)]">
                {{ t('design.primitives.note_note') }}
              </p>
            </UiCard>
          </div>

          <!-- Form controls -->
          <UiCard>
            <h3 class="font-display text-title">{{ t('design.primitives.form_title') }}</h3>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
              <UiInput
                v-model="sampleName"
                :label="t('design.primitives.display_name')"
                :placeholder="t('design.primitives.display_name_placeholder')"
                :hint="t('design.primitives.display_name_hint')"
              />
              <UiInput
                model-value="not-an-email"
                :label="t('design.primitives.email')"
                icon="user"
                :error="t('design.primitives.email_error')"
              />
              <UiSelect
                v-model="sampleOrgan"
                :label="t('design.primitives.organ')"
                :placeholder="t('design.primitives.organ_placeholder')"
                :options="[
                  { value: 'heart', label: t('design.primitives.heart') },
                  { value: 'lungs', label: t('design.primitives.lungs') },
                  { value: 'brain', label: t('design.primitives.brain') },
                ]"
              />
              <UiInput
                :model-value="t('design.primitives.locked')"
                :label="t('design.primitives.disabled')"
                disabled
              />
              <UiTextarea
                v-model="sampleNote"
                class="sm:col-span-2"
                :label="t('design.primitives.notes')"
                :placeholder="t('design.primitives.notes_placeholder')"
                :maxlength="280"
              />
            </div>

            <div class="mt-6 grid gap-5 sm:grid-cols-2">
              <UiSwitch
                v-model="sampleTimed"
                :label="t('design.primitives.timed')"
                :description="t('design.primitives.timed_note', { count: 60 })"
              />
              <UiSwitch
                v-model="sampleProctored"
                :label="t('design.primitives.proctored')"
                :description="t('design.primitives.proctored_note')"
              />
              <UiSwitch :model-value="true" :label="t('design.primitives.disabled_on')" disabled />
              <UiSwitch v-model="sampleTimed" size="sm" :label="t('design.primitives.small')" />
            </div>

            <div class="mt-6 flex flex-wrap items-center gap-4">
              <UiSegmented
                v-model="sampleMode"
                :label="t('design.primitives.mode')"
                :options="[
                  { value: 'practice', label: t('design.primitives.practice'), icon: 'book-open' },
                  { value: 'exam', label: t('design.primitives.exam'), icon: 'shield-check' },
                ]"
              />
              <UiSegmented
                v-model="sampleAxis"
                :label="t('design.primitives.axis')"
                size="sm"
                :options="[
                  { value: 'x', label: 'X' },
                  { value: 'y', label: 'Y' },
                  { value: 'z', label: 'Z' },
                ]"
              />
            </div>
          </UiCard>

          <!-- Tabs -->
          <UiCard>
            <h3 class="font-display text-title">UiTabs</h3>
            <UiTabs
              v-model="sampleTab"
              class="mt-4"
              :label="t('design.primitives.tabs_label')"
              :tabs="[
                { key: 'overview', label: t('design.primitives.overview'), icon: 'info' },
                {
                  key: 'structures',
                  label: t('design.primitives.structures'),
                  icon: 'crosshair',
                  badge: 12,
                },
                { key: 'clinical', label: t('design.primitives.clinical'), icon: 'stethoscope' },
                { key: 'locked', label: t('design.primitives.locked'), disabled: true },
              ]"
            >
              <template #overview>
                <p class="font-body text-[var(--color-ink-soft)]">
                  {{ t('design.primitives.overview_body') }}
                </p>
              </template>
              <template #structures>
                <p class="font-body text-[var(--color-ink-soft)]">
                  {{ t('design.primitives.structures_body') }}
                </p>
              </template>
              <template #clinical>
                <p class="font-body text-[var(--color-ink-soft)]">
                  {{ t('design.primitives.clinical_body') }}
                </p>
              </template>
            </UiTabs>
            <UiTabs
              v-model="sampleTab"
              class="mt-6"
              variant="pill"
              :label="t('design.primitives.tabs_label_pill')"
              :tabs="[
                { key: 'overview', label: t('design.primitives.overview') },
                { key: 'structures', label: t('design.primitives.structures') },
                { key: 'clinical', label: t('design.primitives.clinical') },
              ]"
            >
              <template #default="{ active }">
                <p class="text-ui text-[var(--color-ink-soft)]">
                  {{ t('design.primitives.active', { tab: t(`design.primitives.${active}`) }) }}
                </p>
              </template>
            </UiTabs>
          </UiCard>

          <!-- Data display -->
          <UiCard>
            <h3 class="font-display text-title">{{ t('design.primitives.data_title') }}</h3>
            <div class="mt-5 grid gap-6 sm:grid-cols-3">
              <UiStat
                :label="t('design.primitives.mastery')"
                :value="n(0.72, { style: 'percent' })"
                icon="brain"
                :hint="t('design.primitives.mastery_hint', { count: 3 })"
                :trend="8"
              />
              <UiStat
                :label="t('design.primitives.streak')"
                :value="t('design.primitives.streak_value', { count: 5 })"
                icon="flame"
                tone="warning"
              />
              <UiStat
                :label="t('design.primitives.exams_passed')"
                :value="n(2)"
                icon="award"
                tone="success"
                :trend="-1"
              />
            </div>
            <div class="mt-6 flex flex-wrap items-center gap-5">
              <UiProgressRing :value="ringValue" :label="t('design.primitives.ring_sample')" />
              <UiProgressRing
                :value="100"
                :label="t('design.primitives.ring_complete')"
                tone="success"
                :size="56"
              />
              <UiProgressRing
                :value="35"
                :label="t('design.primitives.ring_weak')"
                tone="danger"
                :size="48"
                :stroke="5"
              />
              <UiProgressRing
                :value="3"
                :max="10"
                :label="t('design.primitives.ring_answered')"
                tone="info"
                :size="72"
              >
                <span class="text-[0.8125rem]">{{ n(3) }}/{{ n(10) }}</span>
              </UiProgressRing>
              <UiButton variant="secondary" size="sm" @click="ringValue = (ringValue + 17) % 101">
                {{ t('design.primitives.advance') }}
              </UiButton>
            </div>
          </UiCard>

          <!-- Feedback -->
          <div class="grid gap-6 lg:grid-cols-2">
            <UiCard>
              <h3 class="font-display text-title">UiSkeleton</h3>
              <div
                class="mt-5 flex items-center gap-4"
                aria-busy="true"
                :aria-label="t('design.primitives.loading')"
              >
                <UiSkeleton width="3.5rem" height="3.5rem" rounded="full" />
                <div class="flex-1 space-y-2">
                  <UiSkeleton width="45%" height="1.1rem" />
                  <UiSkeleton :lines="3" height="0.7rem" />
                </div>
              </div>
            </UiCard>
            <UiCard padding="none">
              <UiEmptyState
                compact
                icon="cards"
                :title="t('design.primitives.empty_title')"
                :description="t('design.primitives.empty_body')"
              >
                <template #actions>
                  <UiButton size="sm" variant="soft" icon="plus">{{
                    t('design.primitives.empty_action')
                  }}</UiButton>
                </template>
              </UiEmptyState>
            </UiCard>
          </div>

          <!-- Overlay -->
          <UiCard>
            <h3 class="font-display text-title">{{ t('design.primitives.overlay_title') }}</h3>
            <div class="mt-5 flex flex-wrap items-center gap-3">
              <UiButton icon="shield-check" @click="modalOpen = true">{{
                t('design.primitives.open_dialog')
              }}</UiButton>
              <UiTooltip :text="t('design.primitives.reset_tip')">
                <UiButton
                  variant="secondary"
                  icon="reset"
                  :aria-label="t('design.primitives.reset_view')"
                />
              </UiTooltip>
              <UiTooltip :text="t('design.primitives.below_tip')" placement="bottom">
                <UiButton variant="ghost" icon="info">{{
                  t('design.primitives.hover_me')
                }}</UiButton>
              </UiTooltip>
            </div>

            <UiModal
              v-model:open="modalOpen"
              :title="t('design.primitives.modal_title')"
              :description="t('design.primitives.modal_body')"
            >
              <p class="font-body text-[var(--color-ink-soft)]">
                {{ t('design.primitives.modal_note') }}
              </p>
              <template #footer="{ close }">
                <UiButton variant="ghost" @click="close">{{
                  t('design.primitives.cancel')
                }}</UiButton>
                <UiButton icon="play" @click="close">{{ t('design.primitives.begin') }}</UiButton>
              </template>
            </UiModal>
          </UiCard>

          <!-- Sound -->
          <UiCard>
            <div class="flex flex-wrap items-center justify-between gap-3">
              <h3 class="font-display text-title">{{ t('design.primitives.sound_title') }}</h3>
              <UiButton
                variant="secondary"
                size="sm"
                :icon="muted ? 'volume-off' : 'volume'"
                :aria-pressed="muted ? 'false' : 'true'"
                @click="toggleMute"
              >
                {{ muted ? t('design.primitives.sound_off') : t('design.primitives.sound_on') }}
              </UiButton>
            </div>
            <p class="mt-2 font-body text-[var(--color-ink-soft)]">
              {{ t('design.primitives.sound_lead') }}
            </p>
            <div class="mt-4 flex flex-wrap gap-2">
              <UiButton
                v-for="cue in SOUND_CUES"
                :key="cue"
                variant="soft"
                size="sm"
                @click="play(cue)"
              >
                {{ cue }}
              </UiButton>
            </div>
          </UiCard>

          <!-- Icons -->
          <UiCard>
            <h3 class="font-display text-title">{{ t('design.primitives.icons_title') }}</h3>
            <p class="mt-2 font-body text-[var(--color-ink-soft)]">
              {{ t('design.primitives.icons_lead', { count: ICON_NAMES.length }) }}
            </p>
            <ul class="mt-5 grid grid-cols-3 gap-2 sm:grid-cols-6 lg:grid-cols-8">
              <li
                v-for="name in ICON_NAMES"
                :key="name"
                class="flex flex-col items-center gap-1.5 rounded-tile p-2 text-[var(--color-ink-soft)] hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)]"
              >
                <Icon :name="name" class="size-5" />
                <span class="max-w-full truncate font-mono text-[0.625rem]">{{ name }}</span>
              </li>
            </ul>
          </UiCard>
        </div>
      </section>
    </div>
  </div>
</template>
