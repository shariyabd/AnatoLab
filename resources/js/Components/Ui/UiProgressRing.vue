<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '@/i18n/useI18n'
import { TONE_INK, type UiTone } from './types'

/**
 * A circular progress meter — handover 18 (C7).
 *
 * role="progressbar" with the numbers, so the ring is read as "Mastery, 72
 * percent" rather than as a picture. The arc animates its dash offset; the
 * global reduced-motion rule makes that instant. The centre shows the percent
 * by default, or whatever the default slot supplies.
 */
const props = withDefaults(
  defineProps<{
    value: number
    max?: number
    /** Diameter in px. */
    size?: number
    /** Stroke width in px. */
    stroke?: number
    /** Accessible name. */
    label: string
    tone?: UiTone
    showValue?: boolean
  }>(),
  { max: 100, size: 64, stroke: 6, tone: 'accent', showValue: true },
)

const fraction = computed(() =>
  props.max <= 0 ? 0 : Math.min(1, Math.max(0, props.value / props.max)),
)
// The centre and the spoken value in the reader's digits (handover 19, C3).
const { n } = useI18n()
const percentText = computed(() => n(fraction.value, { style: 'percent' }))
const radius = computed(() => (props.size - props.stroke) / 2)
const circumference = computed(() => 2 * Math.PI * radius.value)
const offset = computed(() => circumference.value * (1 - fraction.value))
</script>

<template>
  <div
    class="relative inline-flex shrink-0 items-center justify-center"
    :style="{ width: `${size}px`, height: `${size}px` }"
    role="progressbar"
    :aria-label="label"
    :aria-valuenow="Math.round(value)"
    aria-valuemin="0"
    :aria-valuemax="max"
    :aria-valuetext="percentText"
  >
    <svg :width="size" :height="size" class="-rotate-90" aria-hidden="true">
      <circle
        :cx="size / 2"
        :cy="size / 2"
        :r="radius"
        fill="none"
        stroke="var(--color-surface-sunk)"
        :stroke-width="stroke"
      />
      <circle
        :cx="size / 2"
        :cy="size / 2"
        :r="radius"
        fill="none"
        :stroke="TONE_INK[tone]"
        :stroke-width="stroke"
        stroke-linecap="round"
        :stroke-dasharray="circumference"
        :stroke-dashoffset="offset"
        class="transition-[stroke-dashoffset] duration-700 ease-[var(--ease-atelier)]"
      />
    </svg>
    <span
      class="absolute inset-0 flex items-center justify-center font-semibold tabular-nums text-[var(--color-ink)]"
      :style="{ fontSize: `${Math.max(11, size * 0.24)}px` }"
    >
      <slot>
        <template v-if="showValue">{{ percentText }}</template>
      </slot>
    </span>
  </div>
</template>
