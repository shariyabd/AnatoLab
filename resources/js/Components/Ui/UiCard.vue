<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'

/**
 * The card — handover 18 (C7).
 *
 * White surface, warm hairline, the atelier's soft two-layer shadow and the
 * 18px card radius. `interactive` (or an `href`) adds the hover lift; `tone`
 * swaps the ground for the sunk paper, the accent tint or the tip-note yellow
 * without changing the shape.
 *
 * Slots: `header` (rendered above a hairline), default, `footer` (below one).
 */
const props = withDefaults(
  defineProps<{
    /** Element to render when there is no `href`. */
    as?: string
    href?: string | null
    padding?: 'none' | 'sm' | 'md' | 'lg'
    tone?: 'surface' | 'sunk' | 'accent' | 'note'
    interactive?: boolean
  }>(),
  { as: 'div', href: null, padding: 'md', tone: 'surface', interactive: false },
)

const PADDING = { none: '', sm: 'p-4', md: 'p-5 sm:p-6', lg: 'p-6 sm:p-8' } as const

const EDGE_PADDING = {
  none: 'px-5 py-4',
  sm: 'px-4 py-3',
  md: 'px-5 py-4 sm:px-6',
  lg: 'px-6 py-5 sm:px-8',
} as const

const TONES = {
  surface: 'bg-[var(--color-surface)] border-[var(--color-hairline)]',
  sunk: 'bg-[var(--color-surface-sunk)] border-transparent shadow-none',
  accent: 'bg-[var(--color-accent-soft)] border-transparent shadow-none',
  note: 'bg-[var(--color-note)] border-[var(--color-note-edge)] shadow-none',
} as const

const lifts = computed(() => props.interactive || props.href !== null)

const classes = computed(() => [
  'block rounded-card border shadow-card text-[var(--color-ink)]',
  TONES[props.tone],
  lifts.value
    ? 'transition-[transform,box-shadow,border-color] duration-[var(--duration-base)] ease-[var(--ease-atelier)] hover:-translate-y-0.5 hover:border-[var(--color-hairline-strong)] hover:shadow-[var(--shadow-lift)] motion-reduce:hover:translate-y-0'
    : '',
])
</script>

<template>
  <component :is="href !== null ? Link : as" :href="href ?? undefined" :class="classes">
    <div
      v-if="$slots.header"
      class="border-b border-[var(--color-hairline)]"
      :class="EDGE_PADDING[padding]"
    >
      <slot name="header" />
    </div>

    <div :class="PADDING[padding]">
      <slot />
    </div>

    <div
      v-if="$slots.footer"
      class="border-t border-[var(--color-hairline)]"
      :class="EDGE_PADDING[padding]"
    >
      <slot name="footer" />
    </div>
  </component>
</template>
