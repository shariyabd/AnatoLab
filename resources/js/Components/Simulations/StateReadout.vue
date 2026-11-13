<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '@/i18n'
import type { SimulationReadout, SimulationStep } from '@/types/simulations'

/**
 * The dials: what each variable is now, and how far that is from its range.
 *
 * Displays only. Every value was computed in PHP and clamped to the bounds
 * shown here (docs/architecture.md §12); the gauge's sweep is the one number
 * derived locally, and it is a percentage of a range the server declared.
 *
 * Each reading is a small card with a half-circle gauge (handover 18). The
 * numeric value is the reading a screen reader gets; the gauge is
 * `aria-hidden` because it restates the number beside it.
 */
const props = defineProps<{
  readouts: readonly SimulationReadout[]
  step: SimulationStep
  accentColor: string
}>()

const { t, n } = useI18n()

/** A reading at the readout's own precision, in the locale's digits. */
function fixed(value: number, precision: number): string {
  return n(value, { minimumFractionDigits: precision, maximumFractionDigits: precision })
}

interface Dial {
  readonly key: string
  readonly label: string
  readonly text: string
  readonly percent: number
  readonly unit: string | null
  readonly min: string
  readonly max: string
}

const dials = computed<readonly Dial[]>(() =>
  props.readouts.map((readout) => {
    const value = props.step.variables[readout.key] ?? readout.min
    const span = readout.max - readout.min
    const percent = span <= 0 ? 0 : Math.round(((value - readout.min) / span) * 100)

    return {
      key: readout.key,
      label: readout.label,
      text: fixed(value, readout.precision),
      percent: Math.min(100, Math.max(0, percent)),
      unit: readout.unit,
      min: fixed(readout.min, readout.precision),
      max: fixed(readout.max, readout.precision),
    }
  }),
)

/** Half-circle arc of radius 40 centred at (50, 50): length π·40. */
const ARC_LENGTH = Math.PI * 40
</script>

<template>
  <section aria-labelledby="simulation-readouts">
    <h2 id="simulation-readouts" class="text-label uppercase text-[var(--color-ink-soft)]">
      {{ t('simulations.readout.heading') }}
    </h2>

    <ul class="mt-3 grid grid-cols-2 gap-2.5">
      <li
        v-for="dial in dials"
        :key="dial.key"
        class="flex flex-col items-center rounded-tile border border-[var(--color-hairline)] bg-[var(--color-surface)] px-3 pt-3 pb-3.5 text-center shadow-card"
      >
        <svg viewBox="0 0 100 56" class="w-full max-w-[7.5rem]" aria-hidden="true">
          <path
            d="M 10 50 A 40 40 0 0 1 90 50"
            fill="none"
            stroke="var(--color-surface-sunk)"
            stroke-width="9"
            stroke-linecap="round"
          />
          <path
            d="M 10 50 A 40 40 0 0 1 90 50"
            fill="none"
            :stroke="accentColor"
            stroke-width="9"
            stroke-linecap="round"
            :stroke-dasharray="ARC_LENGTH"
            :stroke-dashoffset="ARC_LENGTH * (1 - dial.percent / 100)"
            class="transition-[stroke-dashoffset] duration-[var(--duration-slow)] ease-[var(--ease-atelier)] motion-reduce:transition-none"
          />
        </svg>
        <p class="-mt-3 font-display text-[1.375rem] leading-none font-semibold tabular-nums">
          <span class="sr-only"
            >{{ t('simulations.readout.value_label', { label: dial.label }) }} </span
          >{{ dial.text }}
        </p>
        <p v-if="dial.unit" class="mt-1 text-[0.75rem] text-[var(--color-ink-muted)]">
          {{ dial.unit }}
        </p>
        <p
          class="mt-2 text-[0.8125rem] font-medium text-[var(--color-ink-soft)]"
          aria-hidden="true"
        >
          {{ dial.label }}
        </p>
        <p class="sr-only">
          {{ t('simulations.readout.range', { min: dial.min, max: dial.max }) }}
        </p>
      </li>
    </ul>
  </section>
</template>
