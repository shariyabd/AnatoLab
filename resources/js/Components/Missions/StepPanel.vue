<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiBadge, UiButton, UiCard, UiSwitch } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { MissionStep, StructureDto, StructureId } from '@/types/missions'

/**
 * The current step, and every way of answering it.
 *
 * **It holds no target.** `MissionStep` has no field that could name one — the
 * payload never carries one (invariant 4) — so this component cannot mark
 * anything itself even by accident, and there is nothing here for a
 * well-meaning refactor to start comparing.
 *
 * Clicking a marker is a 3D interaction, and every 3D interaction needs a
 * keyboard and screen-reader equivalent in the same commit that adds it
 * (docs/engineering.md §4). That equivalent is the visually-hidden structure
 * list below: real buttons, in the tab order, carrying the same `structureId`
 * the canvas would emit. "Answer from a list" puts it on screen for anyone who
 * would rather pick a name than a dot (handover 18); it is off by default
 * because a visible list narrows a nine-way choice for everyone — the same
 * reason `QuestionCard` keeps its own list hidden until asked.
 *
 * A hint's cost is stated before it is shown: asking opens a confirmation, and
 * only "Show the hint" reveals it and marks the step hinted.
 */
const props = defineProps<{
  step: MissionStep
  index: number
  total: number
  structures: readonly StructureDto[]
  ordered: boolean
  disabled: boolean
  hintShown: boolean
  canGoBack: boolean
  /** Points on offer, for the hint warning. */
  pointsCorrect?: number
  pointsAfterHint?: number
}>()

const emit = defineEmits<{
  (event: 'pick', structureId: StructureId): void
  (event: 'skip'): void
  (event: 'back'): void
  (event: 'show-hint'): void
}>()

const { t, intlLocale } = useI18n()

/** A preference, not an answer: survives from step to step. */
const listMode = ref(false)
const confirmingHint = ref(false)

const sortedStructures = computed(() =>
  [...props.structures].sort((a, b) => a.name.localeCompare(b.name, intlLocale.value)),
)

watch(
  () => props.index,
  () => {
    confirmingHint.value = false
  },
)

function revealHint(): void {
  confirmingHint.value = false
  emit('show-hint')
}
</script>

<template>
  <UiCard as="section" padding="md" aria-labelledby="mission-step">
    <div class="flex flex-wrap items-center gap-2">
      <UiBadge tone="accent" size="sm" icon="route">{{
        t('missions.step.position', { number: index + 1, total })
      }}</UiBadge>
      <UiBadge size="sm">
        {{ ordered ? t('missions.step.ordered') : t('missions.step.any_order') }}
      </UiBadge>
    </div>

    <h2
      id="mission-step"
      class="mt-3 font-display text-[1.375rem] leading-snug font-semibold text-[var(--color-ink)]"
    >
      {{ step.prompt }}
    </h2>

    <p class="mt-2 flex items-start gap-2 text-[0.8125rem] text-[var(--color-ink-soft)]">
      <Icon name="crosshair" class="mt-0.5 size-4 shrink-0" />
      {{ t('missions.step.instruction') }}
    </p>

    <div class="mt-4 space-y-3">
      <UiSwitch v-model="listMode" size="sm" :label="t('missions.step.list_mode')" />

      <ul v-if="listMode" class="grid max-h-72 gap-1.5 overflow-y-auto pr-1 sm:grid-cols-2">
        <li v-for="structure in sortedStructures" :key="structure.id">
          <button
            type="button"
            class="w-full cursor-pointer rounded-tile border border-[var(--color-hairline)] bg-[var(--color-surface)] px-3 py-2 text-left text-ui text-[var(--color-ink)] transition-colors hover:border-[var(--color-accent-strong)] hover:bg-[var(--color-accent-soft)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)] disabled:cursor-default disabled:opacity-60"
            :disabled="disabled"
            @click="emit('pick', structure.id)"
          >
            {{ structure.name }}
          </button>
        </li>
      </ul>
      <!--
        The keyboard and screen-reader path when the list is not on screen.
        Visually hidden until focus enters it — a sighted keyboard user must see
        which structure they are about to answer with (WCAG 2.4.7).
      -->
      <ul
        v-else
        class="sr-only focus-within:not-sr-only focus-within:grid focus-within:max-h-72 focus-within:gap-1.5 focus-within:overflow-y-auto focus-within:pr-1 sm:focus-within:grid-cols-2"
        :aria-label="t('missions.step.structures')"
      >
        <li v-for="structure in sortedStructures" :key="structure.id">
          <button
            type="button"
            class="w-full cursor-pointer rounded-tile border border-[var(--color-hairline)] bg-[var(--color-surface)] px-3 py-2 text-left text-ui text-[var(--color-ink)] transition-colors hover:border-[var(--color-accent-strong)] hover:bg-[var(--color-accent-soft)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)] disabled:cursor-default disabled:opacity-60"
            :disabled="disabled"
            @click="emit('pick', structure.id)"
          >
            {{ structure.name }}
          </button>
        </li>
      </ul>
    </div>

    <div v-if="step.hint !== null" class="mt-4">
      <p
        v-if="hintShown"
        class="flex gap-2.5 rounded-tile bg-[var(--color-note)] px-4 py-3 text-ui text-[var(--color-ink)]"
      >
        <Icon name="lightbulb" class="mt-0.5 size-4 shrink-0 text-[var(--color-warning-ink)]" />
        <span>
          {{ step.hint }}
          <span class="mt-1 block text-[0.75rem] text-[var(--color-ink-soft)]">
            {{ t('missions.step.hinted_note') }}
          </span>
        </span>
      </p>

      <div
        v-else-if="confirmingHint"
        role="group"
        aria-labelledby="mission-hint-cost"
        class="space-y-3 rounded-tile bg-[var(--color-warning-soft)] px-4 py-3"
      >
        <p id="mission-hint-cost" class="text-[0.8125rem] text-[var(--color-warning-ink)]">
          <template v-if="pointsCorrect !== undefined && pointsAfterHint !== undefined">
            {{
              t('missions.step.hint_cost_points', { after: pointsAfterHint, full: pointsCorrect })
            }}
          </template>
          <template v-else>{{ t('missions.step.hint_cost') }}</template>
          {{ t('missions.step.hint_confirm') }}
        </p>
        <div class="flex flex-wrap gap-2">
          <UiButton size="sm" variant="secondary" icon="lightbulb" sound="open" @click="revealHint">
            {{ t('missions.step.show_hint') }}
          </UiButton>
          <UiButton size="sm" variant="ghost" @click="confirmingHint = false">{{
            t('missions.step.not_now')
          }}</UiButton>
        </div>
      </div>

      <UiButton
        v-else
        size="sm"
        variant="ghost"
        icon="lightbulb"
        :disabled="disabled"
        @click="confirmingHint = true"
      >
        {{ t('missions.step.need_hint') }}
      </UiButton>
    </div>

    <div class="mt-5 flex flex-wrap gap-2 border-t border-[var(--color-hairline)] pt-4">
      <UiButton
        v-if="canGoBack"
        variant="secondary"
        size="sm"
        icon="arrow-left"
        :disabled="disabled"
        @click="emit('back')"
      >
        {{ t('missions.step.back') }}
      </UiButton>

      <UiButton
        variant="ghost"
        size="sm"
        icon="skip-forward"
        :disabled="disabled"
        @click="emit('skip')"
      >
        {{ t('missions.step.skip') }}
      </UiButton>
    </div>
  </UiCard>
</template>
