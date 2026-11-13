<script setup lang="ts">
import Icon from '@/Components/Atelier/Icon.vue'
import { TONE_CLASSES, type UiTone } from './types'

/**
 * A status pill — handover 18 (C7).
 *
 * Every tone is an ink on its own soft ground, each pairing ≥ 4.5:1 and pinned
 * in resources/js/design/palette.ts. Colour is never the only signal: pass an
 * `icon` or put the state in the words.
 */
withDefaults(
  defineProps<{
    tone?: UiTone
    size?: 'sm' | 'md'
    icon?: string | null
    /** A leading dot in the tone's ink. */
    dot?: boolean
  }>(),
  { tone: 'neutral', size: 'md', icon: null, dot: false },
)
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 rounded-full font-medium whitespace-nowrap"
    :class="[
      TONE_CLASSES[tone],
      size === 'sm' ? 'px-2 py-0.5 text-[0.6875rem]' : 'px-2.5 py-1 text-[0.75rem]',
    ]"
  >
    <span v-if="dot" class="size-1.5 rounded-full bg-current" aria-hidden="true" />
    <Icon v-else-if="icon" :name="icon" class="size-3.5 shrink-0" />
    <slot />
  </span>
</template>
