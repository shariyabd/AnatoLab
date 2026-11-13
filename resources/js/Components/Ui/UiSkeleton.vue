<script setup lang="ts">
/**
 * A loading placeholder — handover 18 (C7).
 *
 * A warm paper shimmer, not a grey block. Hidden from assistive tech: the
 * region that is loading should carry `aria-busy` and say so in words; a
 * dozen announced "blank" shapes help nobody. Under reduced motion the global
 * rule stops the shimmer and leaves a still tint.
 *
 * `lines` > 1 renders a paragraph, the last line shorter.
 */
withDefaults(
  defineProps<{
    width?: string
    height?: string
    rounded?: 'sm' | 'md' | 'card' | 'full'
    lines?: number
  }>(),
  { width: '100%', height: '1rem', rounded: 'md', lines: 1 },
)

const RADIUS = {
  sm: 'rounded',
  md: 'rounded-tile',
  card: 'rounded-card',
  full: 'rounded-full',
} as const
</script>

<template>
  <div v-if="lines > 1" class="flex flex-col gap-2" :style="{ width }" aria-hidden="true">
    <span
      v-for="line in lines"
      :key="line"
      class="atelier-shimmer block"
      :class="RADIUS[rounded]"
      :style="{ height, width: line === lines ? '62%' : '100%' }"
    />
  </div>
  <span
    v-else
    class="atelier-shimmer block"
    :class="RADIUS[rounded]"
    :style="{ width, height }"
    aria-hidden="true"
  />
</template>
