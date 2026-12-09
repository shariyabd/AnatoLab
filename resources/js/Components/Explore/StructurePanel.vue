<script setup lang="ts">
import { computed, shallowRef, watch } from 'vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import ModeTerm from '@/Components/Learning/ModeTerm.vue'
import { UiBadge, UiButton, UiEmptyState, UiSkeleton, type UiTone } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { StructureDetail, StructureDto, StructureId } from '@/types/explore'

/**
 * The selected structure, what it connects to, and a side-by-side compare —
 * the Explore panel's Structure tab (handover 18, W2-EXPLORE).
 *
 * Two sources, on purpose. Everything except `location` and
 * `relatedStructures` comes from the `StructureDto` the page already holds, so
 * the tab is populated the instant a structure is selected — before, and
 * whether or not, the detail request lands. `detail` only ever adds.
 *
 * **Compare** pins the structure on screen; the next one selected is shown
 * beside it (name, function, location, difficulty) until the student clears
 * it. The pin is view state local to this panel and goes with the organ: a
 * structure from the organ that just left has nothing to be compared against.
 *
 * Display only: no fetching (docs/engineering.md §4).
 */
const props = withDefaults(
  defineProps<{
    structure: StructureDto | null
    detail: StructureDetail | null
    detailLoading?: boolean
    detailFailed: boolean
    /** Related structures outside the loaded organ cannot be selected in it. */
    selectableIds: readonly StructureId[]
    /** The organ on stage; a change clears the pin. */
    organSlug: string | null
  }>(),
  { detailLoading: false },
)

defineEmits<{
  (event: 'select-related', id: StructureId): void
}>()

const { t } = useI18n()

/** Guards against a detail response for a structure the student has left. */
const currentDetail = computed(() =>
  props.detail !== null && props.structure !== null && props.detail.id === props.structure.id
    ? props.detail
    : null,
)

const related = computed(() => currentDetail.value?.relatedStructures ?? [])
const location = computed(() => currentDetail.value?.location ?? null)

interface Pinned {
  readonly structure: StructureDto
  readonly location: string | null
}

const pinned = shallowRef<Pinned | null>(null)

function pin(): void {
  if (props.structure === null) return
  pinned.value = { structure: props.structure, location: location.value }
}

function clearPin(): void {
  pinned.value = null
}

// The location arrives with the detail request, which may land after the pin.
watch(currentDetail, (detail) => {
  const current = pinned.value
  if (detail === null || current === null) return
  if (detail.id === current.structure.id && current.location === null) {
    pinned.value = { ...current, location: detail.location }
  }
})

watch(
  () => props.organSlug,
  () => clearPin(),
)

const comparing = computed(
  () =>
    pinned.value !== null &&
    props.structure !== null &&
    pinned.value.structure.id !== props.structure.id,
)

const pinnedIsCurrent = computed(
  () => pinned.value !== null && pinned.value.structure.id === props.structure?.id,
)

const DIFFICULTY_TONES: Record<number, UiTone> = { 1: 'success', 2: 'info', 3: 'warning' }

function difficulty(level: number): { label: string; tone: UiTone } {
  const tone = DIFFICULTY_TONES[level]
  if (tone === undefined) {
    return { label: t('explore.structure.difficulty_level', { level }), tone: 'neutral' }
  }
  return { label: t(`explore.structure.difficulty_${String(level)}`), tone }
}

interface CompareRow {
  readonly label: string
  readonly left: string
  readonly right: string
}

const rows = computed<CompareRow[]>(() => {
  const left = pinned.value
  const right = props.structure
  if (left === null || right === null) return []

  const dash = '—'

  return [
    {
      label: t('explore.structure.what_it_does'),
      left: left.structure.function ?? dash,
      right: right.function ?? dash,
    },
    {
      label: t('explore.structure.where_it_is'),
      left: left.location ?? dash,
      right: location.value ?? dash,
    },
    {
      label: t('explore.structure.difficulty'),
      left: difficulty(left.structure.difficulty).label,
      right: difficulty(right.difficulty).label,
    },
  ]
})
</script>

<template>
  <section
    class="rounded-card bg-[var(--color-surface)] p-5 shadow-card sm:p-6"
    aria-labelledby="info-structure-heading"
  >
    <SectionLabel tag="h2" id="info-structure-heading">
      {{ t('explore.structure.heading') }}
    </SectionLabel>

    <UiEmptyState
      v-if="structure === null"
      compact
      icon="crosshair"
      :title="t('explore.structure.empty_title')"
      :description="t('explore.structure.empty_description')"
      class="mt-2"
    />

    <div v-else class="mt-3 space-y-5">
      <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
          <h3 class="font-display text-title">{{ structure.name }}</h3>
          <p
            v-if="structure.taTerm"
            class="mt-0.5 font-body text-[0.9375rem] italic text-[var(--color-ink-muted)]"
          >
            {{ structure.taTerm }}
          </p>
        </div>
        <UiBadge :tone="difficulty(structure.difficulty).tone" size="sm" class="mt-1.5 shrink-0">
          {{ difficulty(structure.difficulty).label }}
        </UiBadge>
      </div>

      <!-- Handover 24: the description by learning mode. -->
      <ModeTerm
        :name="structure.name"
        :ta-term="structure.taTerm"
        :description="structure.description"
        :explorer-description="currentDetail?.explorerDescription ?? null"
        :advanced-notes="currentDetail?.advancedNotes ?? null"
      />

      <div v-if="structure.function">
        <SectionLabel tag="h4">{{ t('explore.structure.what_it_does') }}</SectionLabel>
        <p class="mt-1 font-body text-body text-[var(--color-ink-soft)]">
          {{ structure.function }}
        </p>
      </div>

      <div v-if="detailLoading && currentDetail === null" class="space-y-2" aria-hidden="true">
        <UiSkeleton width="30%" height="0.7rem" />
        <UiSkeleton :lines="2" />
      </div>

      <div v-if="location">
        <SectionLabel tag="h4">{{ t('explore.structure.where_it_is') }}</SectionLabel>
        <p class="mt-1 font-body text-body text-[var(--color-ink-soft)]">{{ location }}</p>
      </div>

      <div v-if="related.length > 0">
        <SectionLabel tag="h4">{{ t('explore.structure.related') }}</SectionLabel>
        <ul class="mt-2 flex flex-wrap gap-1.5">
          <li v-for="link in related" :key="link.id">
            <button
              v-if="selectableIds.includes(link.id)"
              type="button"
              class="inline-flex cursor-pointer items-center gap-1 rounded-full border border-[var(--color-hairline-strong)] bg-[var(--color-surface)] px-3 py-1 text-[0.8125rem] font-medium text-[var(--color-ink)] transition-colors hover:border-[var(--color-accent)] hover:bg-[var(--color-accent-soft)] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[var(--color-accent-strong)]"
              :title="link.relationLabel ?? undefined"
              @click="$emit('select-related', link.id)"
            >
              {{ link.name }}
            </button>
            <span
              v-else
              class="inline-flex items-center rounded-full bg-[var(--color-surface-sunk)] px-3 py-1 text-[0.8125rem] text-[var(--color-ink-soft)]"
              :title="link.relationLabel ?? undefined"
            >
              {{ link.name }}
            </span>
          </li>
        </ul>
      </div>

      <!--
        Non-fatal by construction: everything above came from the organ
        payload, so a failed detail request costs the related links and
        nothing else.
      -->
      <p v-if="detailFailed" class="text-ui text-[var(--color-ink-muted)]">
        {{ t('explore.structure.related_failed') }}
      </p>

      <div class="border-t border-[var(--color-hairline)] pt-4">
        <div v-if="pinned === null" class="flex items-center justify-between gap-3">
          <p class="text-ui text-[var(--color-ink-soft)]">
            {{ t('explore.structure.compare_prompt') }}
          </p>
          <UiButton variant="secondary" size="sm" icon="layers" class="shrink-0" @click="pin">
            {{ t('explore.structure.compare') }}
          </UiButton>
        </div>

        <div v-else-if="pinnedIsCurrent" class="flex items-center justify-between gap-3">
          <p class="text-ui text-[var(--color-ink-soft)]" role="status">
            {{ t('explore.structure.pinned') }}
          </p>
          <UiButton variant="ghost" size="sm" icon="close" class="shrink-0" @click="clearPin">
            {{ t('explore.structure.clear') }}
          </UiButton>
        </div>

        <div
          v-else-if="comparing && pinned"
          class="rounded-tile bg-[var(--color-surface-sunk)] p-4"
          role="region"
          :aria-label="t('explore.structure.comparison_label')"
        >
          <div class="flex items-center justify-between gap-2">
            <SectionLabel tag="h4">{{ t('explore.structure.comparison') }}</SectionLabel>
            <UiButton variant="ghost" size="sm" icon="close" @click="clearPin">
              {{ t('explore.structure.clear') }}
            </UiButton>
          </div>

          <div class="mt-2 grid grid-cols-2 gap-x-4" aria-hidden="true">
            <p class="font-display text-[1.0625rem] leading-tight">{{ pinned.structure.name }}</p>
            <p class="font-display text-[1.0625rem] leading-tight">{{ structure.name }}</p>
          </div>

          <dl class="mt-2">
            <div
              v-for="row in rows"
              :key="row.label"
              class="border-t border-[var(--color-hairline)] py-2"
            >
              <dt class="text-label uppercase text-[var(--color-ink-soft)]">{{ row.label }}</dt>
              <dd class="mt-1 grid grid-cols-2 gap-x-4 text-ui text-[var(--color-ink)]">
                <span>
                  <span class="sr-only">{{ pinned.structure.name }}: </span>{{ row.left }}
                </span>
                <span
                  ><span class="sr-only">{{ structure.name }}: </span>{{ row.right }}</span
                >
              </dd>
            </div>
          </dl>
        </div>
      </div>
    </div>
  </section>
</template>
