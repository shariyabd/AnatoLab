<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'
import { UiBadge, UiButton, UiEmptyState, type UiTone } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { ConditionCategory, OrganConditionDto } from '@/types/body'

/**
 * Healthy vs unhealthy — the Explore panel's Health tab (handover 19, C4/C5).
 *
 * Display only. Choosing a condition, moving its severity and turning compare
 * on are emitted; the page turns them into viewer commands
 * (`applyCondition`, `setCompareMode`) and passes the result back as props.
 * That keeps one owner for what the model shows, and lets this panel work
 * unchanged with no 3D at all: with `viewerAvailable` false the model
 * controls go, and every condition can still be read.
 *
 * Every picture here is generated from the healthy mesh (decision D4), and
 * the panel says so above the list in both languages — never only in a
 * tooltip.
 */
const props = withDefaults(
  defineProps<{
    organName: string
    conditions: readonly OrganConditionDto[]
    /** The condition on the model, by slug. */
    activeSlug: string | null
    /** 0–1, the severity on the model. */
    intensity: number
    compare: boolean
    viewerAvailable?: boolean
  }>(),
  { viewerAvailable: true },
)

const emit = defineEmits<{
  (event: 'select', condition: OrganConditionDto): void
  (event: 'clear'): void
  (event: 'intensity', value: number): void
  (event: 'compare', enabled: boolean): void
}>()

const { t } = useI18n()

const CATEGORY_TONES: Record<ConditionCategory, UiTone> = {
  lifestyle: 'warning',
  disease: 'danger',
  injury: 'info',
  ageing: 'neutral',
}

const active = computed(
  () => props.conditions.find((condition) => condition.slug === props.activeSlug) ?? null,
)

const percent = computed(() => Math.round(props.intensity * 100))

function onIntensity(event: Event): void {
  const value = Number((event.target as HTMLInputElement).value)
  if (Number.isFinite(value)) emit('intensity', Math.min(1, Math.max(0, value / 100)))
}

function choose(condition: OrganConditionDto): void {
  if (condition.slug === props.activeSlug) return
  emit('select', condition)
}

/** The lists under a selected condition, in reading order; empty ones are skipped. */
const detailLists = computed(() => {
  const condition = active.value
  if (condition === null) return []

  return [
    { key: 'causes', icon: 'alert', title: t('health.causes'), items: condition.causes },
    { key: 'signs', icon: 'stethoscope', title: t('health.signs'), items: condition.signs },
    {
      key: 'prevention',
      icon: 'shield-check',
      title: t('health.prevention'),
      items: condition.prevention,
    },
  ].filter((list) => list.items.length > 0)
})

const announcement = computed(() =>
  active.value === null ? '' : t('health.announce_applied', { condition: active.value.name }),
)
</script>

<template>
  <section
    class="rounded-card bg-[var(--color-surface)] p-5 shadow-card sm:p-6"
    aria-labelledby="health-heading"
    data-health-panel
  >
    <SectionLabel tag="h2" id="health-heading">{{ t('health.heading') }}</SectionLabel>

    <UiEmptyState
      v-if="conditions.length === 0"
      compact
      icon="heart-pulse"
      :title="t('health.empty_title')"
      :description="t('health.empty_description')"
      class="mt-2"
    />

    <template v-else>
      <p class="mt-2 font-body text-body text-[var(--color-ink-soft)]">
        {{ t('health.intro', { organ: organName }) }}
      </p>

      <!-- D4: said up front, in words, in both languages. -->
      <div
        class="mt-4 flex gap-3 rounded-tile border border-[var(--color-note-edge)] bg-[var(--color-note)] p-3.5"
        data-illustrative-note
      >
        <Icon name="info" class="mt-0.5 size-4 shrink-0 text-[var(--color-warning-ink)]" />
        <div class="min-w-0">
          <p class="text-ui font-semibold text-[var(--color-ink)]">
            {{ t('health.illustrative_title') }}
          </p>
          <p class="mt-0.5 text-[0.875rem] leading-relaxed text-[var(--color-ink-soft)]">
            {{ t('health.illustrative_note') }}
          </p>
        </div>
      </div>

      <p
        v-if="!viewerAvailable"
        class="mt-3 text-ui text-[var(--color-ink-muted)]"
        data-viewer-unavailable
      >
        {{ t('health.viewer_unavailable') }}
      </p>

      <ul class="mt-4 space-y-2" :aria-label="t('health.list_label')">
        <li v-for="condition in conditions" :key="condition.slug">
          <button
            type="button"
            class="flex w-full cursor-pointer items-start gap-3 rounded-tile border px-3.5 py-3 text-left transition-[background-color,border-color] duration-[var(--duration-quick)] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[var(--color-accent-strong)]"
            :class="
              condition.slug === activeSlug
                ? 'border-[color-mix(in_srgb,var(--color-accent)_45%,transparent)] bg-[var(--color-accent-soft)]'
                : 'border-[var(--color-hairline)] hover:bg-[var(--color-paper)]'
            "
            :aria-pressed="condition.slug === activeSlug"
            :data-condition="condition.slug"
            @click="choose(condition)"
          >
            <span
              class="mt-1 flex size-4 shrink-0 items-center justify-center rounded-full border-2"
              :class="
                condition.slug === activeSlug
                  ? 'border-[var(--color-accent-strong)]'
                  : 'border-[var(--color-hairline-strong)]'
              "
              aria-hidden="true"
            >
              <span
                v-if="condition.slug === activeSlug"
                class="size-2 rounded-full bg-[var(--color-accent-strong)]"
              />
            </span>
            <span class="min-w-0 flex-1">
              <span
                class="block font-display text-[1.0625rem] leading-snug text-[var(--color-ink)]"
              >
                {{ condition.name }}
              </span>
              <span
                :class="condition.slug === activeSlug ? 'block' : 'line-clamp-2'"
                class="mt-0.5 text-[0.8125rem] leading-snug text-[var(--color-ink-soft)]"
              >
                {{ condition.summary }}
              </span>
            </span>
            <UiBadge :tone="CATEGORY_TONES[condition.category]" size="sm" class="mt-0.5 shrink-0">
              {{ t(`health.category.${condition.category}`) }}
            </UiBadge>
          </button>
          <!--
            The chosen condition opens in place, under its own card: model
            controls first, then what a student should know about it.
          -->
          <div
            v-if="active && condition.slug === activeSlug"
            class="mt-3 mb-2 space-y-5 px-1"
            data-condition-detail
          >
            <div
              v-if="viewerAvailable"
              class="space-y-4 rounded-tile bg-[var(--color-surface-sunk)] p-4"
            >
              <label class="block">
                <span
                  class="flex items-center justify-between text-ui text-[var(--color-ink-soft)]"
                >
                  {{ t('health.intensity') }}
                  <span class="tabular-nums text-xs text-[var(--color-ink-muted)]">
                    {{ t('health.intensity_value', { value: percent }) }}
                  </span>
                </span>
                <input
                  type="range"
                  min="0"
                  max="100"
                  step="1"
                  :value="percent"
                  class="mt-2 w-full cursor-pointer accent-[var(--color-accent-strong)]"
                  :aria-label="t('health.intensity')"
                  :aria-valuetext="t('health.intensity_value', { value: percent })"
                  data-intensity
                  @input="onIntensity"
                />
                <span class="mt-1 flex justify-between text-xs text-[var(--color-ink-muted)]">
                  <span>{{ t('health.mild') }}</span>
                  <span>{{ t('health.severe') }}</span>
                </span>
              </label>

              <div class="flex flex-wrap gap-2">
                <UiButton
                  :variant="compare ? 'primary' : 'secondary'"
                  size="sm"
                  icon="layers"
                  :aria-pressed="compare"
                  :title="t('health.compare_hint', { condition: active.name })"
                  data-compare-toggle
                  @click="emit('compare', !compare)"
                >
                  {{ compare ? t('health.compare_stop') : t('health.compare') }}
                </UiButton>
                <UiButton variant="ghost" size="sm" icon="heart" data-clear @click="emit('clear')">
                  {{ t('health.show_healthy') }}
                </UiButton>
              </div>
            </div>

            <div v-for="list in detailLists" :key="list.key">
              <SectionLabel tag="h3">{{ list.title }}</SectionLabel>
              <ul class="mt-2 space-y-1.5">
                <li
                  v-for="(item, index) in list.items"
                  :key="index"
                  class="flex gap-2.5 text-[0.9375rem] leading-relaxed text-[var(--color-ink-soft)]"
                >
                  <Icon
                    :name="list.icon"
                    class="mt-1 size-3.5 shrink-0 text-[var(--color-accent-strong)]"
                  />
                  <span class="min-w-0">{{ item }}</span>
                </li>
              </ul>
            </div>
          </div>
        </li>
      </ul>

      <p class="mt-5 flex gap-2 text-xs leading-relaxed text-[var(--color-ink-muted)]">
        <Icon name="stethoscope" class="mt-0.5 size-3.5 shrink-0" />
        {{ t('health.see_a_doctor') }}
      </p>

      <p class="sr-only" role="status" aria-live="polite">{{ announcement }}</p>
    </template>
  </section>
</template>
