<script setup lang="ts">
import { useId } from 'vue'
import { useI18n } from '@/i18n'
import { LEARNING_MODES, type LearningMode } from '@/composables/useLearningMode'

/**
 * Three illustrated cards for Explorer / Student / Advanced — handover 24.
 *
 * A native radio group under a fieldset, so arrow keys, the accessible name
 * and the checked state come from the browser rather than from ARIA wiring.
 * The illustrations are inline SVG (no external assets) and decorative.
 */
defineProps<{ legend: string }>()

const model = defineModel<LearningMode>({ required: true })

const { t } = useI18n()
const name = `learning-mode-${useId()}`
</script>

<template>
  <fieldset>
    <legend class="text-label uppercase text-[var(--color-ink-soft)]">{{ legend }}</legend>

    <div class="mt-3 grid gap-3 sm:grid-cols-3">
      <label
        v-for="mode in LEARNING_MODES"
        :key="mode"
        :data-mode="mode"
        class="group relative flex cursor-pointer flex-col gap-2 rounded-card border-2 bg-[var(--color-surface)] p-4 transition-[border-color,box-shadow] duration-[var(--duration-quick)] focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[var(--color-accent-strong)]"
        :class="
          model === mode
            ? 'border-[var(--color-accent-strong)] shadow-card'
            : 'border-[var(--color-hairline-strong)] hover:border-[var(--color-ink-muted)]'
        "
      >
        <input
          v-model="model"
          type="radio"
          class="sr-only"
          :name="name"
          :value="mode"
          :aria-describedby="`${name}-${mode}-summary`"
        />

        <svg viewBox="0 0 120 64" class="h-16 w-full" aria-hidden="true">
          <rect x="0" y="0" width="120" height="64" rx="12" fill="var(--color-surface-sunk)" />
          <template v-if="mode === 'explorer'">
            <circle cx="40" cy="34" r="16" fill="var(--color-accent)" />
            <circle cx="34" cy="30" r="3" fill="var(--color-on-accent)" />
            <circle cx="46" cy="30" r="3" fill="var(--color-on-accent)" />
            <path
              d="M33 39 Q40 45 47 39"
              stroke="var(--color-on-accent)"
              stroke-width="2.5"
              fill="none"
              stroke-linecap="round"
            />
            <path
              d="M78 18 l4 8 9 1 -7 6 2 9 -8 -5 -8 5 2 -9 -7 -6 9 -1z"
              fill="var(--color-warning-ink)"
            />
          </template>
          <template v-else-if="mode === 'student'">
            <rect
              x="22"
              y="16"
              width="40"
              height="32"
              rx="4"
              fill="var(--color-info-soft)"
              stroke="var(--color-info-ink)"
              stroke-width="2"
            />
            <line x1="28" y1="26" x2="56" y2="26" stroke="var(--color-info-ink)" stroke-width="2" />
            <line x1="28" y1="33" x2="52" y2="33" stroke="var(--color-info-ink)" stroke-width="2" />
            <line x1="28" y1="40" x2="48" y2="40" stroke="var(--color-info-ink)" stroke-width="2" />
            <circle
              cx="88"
              cy="32"
              r="13"
              fill="var(--color-accent-soft)"
              stroke="var(--color-accent-ink)"
              stroke-width="2"
            />
          </template>
          <template v-else>
            <rect
              x="18"
              y="14"
              width="84"
              height="36"
              rx="4"
              fill="var(--color-surface)"
              stroke="var(--color-ink-soft)"
              stroke-width="1.5"
            />
            <text x="26" y="30" font-size="10" font-style="italic" fill="var(--color-ink)">
              Cor, cordis
            </text>
            <line
              x1="26"
              y1="38"
              x2="94"
              y2="38"
              stroke="var(--color-ink-muted)"
              stroke-width="1"
            />
            <line
              x1="26"
              y1="43"
              x2="84"
              y2="43"
              stroke="var(--color-ink-muted)"
              stroke-width="1"
            />
          </template>
        </svg>

        <span class="font-display text-subtitle text-[var(--color-ink)]">
          {{ t(`learning-mode.modes.${mode}.title`) }}
        </span>
        <span class="text-label uppercase text-[var(--color-ink-soft)]">
          {{ t(`learning-mode.modes.${mode}.audience`) }}
        </span>
        <span :id="`${name}-${mode}-summary`" class="text-ui text-[var(--color-ink-soft)]">
          {{ t(`learning-mode.modes.${mode}.summary`) }}
        </span>
      </label>
    </div>
  </fieldset>
</template>
