<script setup lang="ts">
import { computed } from 'vue'
import { ICON_PATHS } from './iconPaths'

/**
 * The line-icon set — handover 15 Phase 1, widened by handover 18 (C7).
 *
 * One stroked 24×24 grid, `currentColor`, no dependency. A packaged icon
 * library would be a new dependency, and every icon the interface needs is a
 * handful of path data — which now lives in ./iconPaths.ts so the set can be
 * listed and tested without mounting a component. The full name list is
 * `ICON_NAMES` there; an unknown name renders an empty (invisible) glyph rather
 * than throwing, so a typo costs an icon, not a page.
 *
 * Decorative by default. An icon that sits beside its own label adds nothing
 * for a screen reader and is hidden from it; pass `title` only where the icon
 * is the only thing naming its control.
 */
const props = withDefaults(
  defineProps<{
    name: string
    /** Accessible name. Omitted, the icon is `aria-hidden`. */
    title?: string | null
    /** Stroke width in the 24-unit grid. */
    weight?: number
  }>(),
  { title: null, weight: 1.6 },
)

const paths = computed(() => ICON_PATHS[props.name] ?? [])
</script>

<template>
  <svg
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    :stroke-width="weight"
    stroke-linecap="round"
    stroke-linejoin="round"
    :role="title === null ? undefined : 'img'"
    :aria-hidden="title === null ? 'true' : undefined"
    :aria-label="title ?? undefined"
    focusable="false"
  >
    <path v-for="(d, index) in paths" :key="index" :d="d" />
  </svg>
</template>
