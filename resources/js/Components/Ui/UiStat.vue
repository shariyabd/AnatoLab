<script setup lang="ts">
import { computed } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { TONE_CLASSES, type UiTone } from './types'

/**
 * One headline number — handover 18 (C7).
 *
 * Eyebrow label, a display-serif value, an optional hint and an optional
 * trend. A trend is a signed number rendered as "+12%" / "−4%" with an arrow,
 * so the direction is in the text as well as the colour.
 */
const props = withDefaults(
  defineProps<{
    label: string
    value: string | number
    hint?: string | null
    icon?: string | null
    tone?: UiTone
    /** Signed change, rendered as a percentage. */
    trend?: number | null
  }>(),
  { hint: null, icon: null, tone: 'accent', trend: null },
)

const trendText = computed(() => {
  if (props.trend === null) return null

  const sign = props.trend > 0 ? '+' : props.trend < 0 ? '−' : ''

  return `${sign}${Math.abs(props.trend)}%`
})
</script>

<template>
  <div class="flex items-start gap-3.5">
    <span
      v-if="icon"
      class="flex size-10 shrink-0 items-center justify-center rounded-tile"
      :class="TONE_CLASSES[tone]"
      aria-hidden="true"
    >
      <Icon :name="icon" class="size-5" />
    </span>
    <div class="min-w-0">
      <p class="text-label uppercase text-[var(--color-ink-soft)]">{{ label }}</p>
      <p class="mt-1 flex items-baseline gap-2">
        <span class="font-display text-[1.75rem] leading-none font-semibold tabular-nums">
          {{ value }}
        </span>
        <span
          v-if="trendText !== null"
          class="inline-flex items-center gap-0.5 text-[0.75rem] font-medium"
          :class="
            (trend ?? 0) >= 0 ? 'text-[var(--color-success-ink)]' : 'text-[var(--color-danger-ink)]'
          "
        >
          <Icon :name="(trend ?? 0) >= 0 ? 'arrow-up' : 'arrow-down'" class="size-3" />
          {{ trendText }}
        </span>
      </p>
      <p v-if="hint" class="mt-1 text-[0.8125rem] text-[var(--color-ink-muted)]">{{ hint }}</p>
      <slot />
    </div>
  </div>
</template>
