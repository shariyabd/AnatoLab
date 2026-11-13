<script setup lang="ts">
import { computed, ref } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'

/**
 * The healthy-vs-condition divider over the stage — handover 19 (C5, D4).
 *
 * The viewer draws the split itself (one scene, two scissored passes: healthy
 * left, condition right); this is only the handle a student drags, plus the
 * two side labels. Its position comes from the viewer (`x`, CSS px from the
 * stage's left edge) and every drag goes straight back as a clientX, so the
 * viewer stays the single owner of where the split is.
 *
 * A real `slider` for assistive technology: arrow keys move it in 2 % steps,
 * Page Up/Down in 10 %, Home/End to the edges.
 */
const props = defineProps<{
  /** Divider position in CSS px from the stage's left edge. */
  x: number
  /** 0–1, for aria-valuenow. */
  split: number
  healthyLabel: string
  conditionLabel: string
  /** Accessible name of the handle. */
  handleLabel: string
  /** Spoken value, already localised (digits included). */
  valueText?: string
}>()

const emit = defineEmits<{
  (event: 'drag', clientX: number): void
  (event: 'nudge', delta: number): void
}>()

const dragging = ref(false)

function onPointerDown(event: PointerEvent): void {
  dragging.value = true
  ;(event.currentTarget as HTMLElement).setPointerCapture?.(event.pointerId)
  event.preventDefault()
  emit('drag', event.clientX)
}

function onPointerMove(event: PointerEvent): void {
  if (!dragging.value) return
  emit('drag', event.clientX)
}

function onPointerUp(event: PointerEvent): void {
  dragging.value = false
  ;(event.currentTarget as HTMLElement).releasePointerCapture?.(event.pointerId)
}

function onKeydown(event: KeyboardEvent): void {
  const steps: Record<string, number> = {
    ArrowLeft: -0.02,
    ArrowDown: -0.02,
    ArrowRight: 0.02,
    ArrowUp: 0.02,
    PageDown: -0.1,
    PageUp: 0.1,
    Home: -1,
    End: 1,
  }
  const delta = steps[event.key]
  if (delta === undefined) return
  event.preventDefault()
  emit('nudge', delta)
}

const percent = computed(() => Math.round(props.split * 100))
</script>

<template>
  <div class="pointer-events-none absolute inset-0 z-[25]" data-compare-divider>
    <!-- Side labels, pinned to the top corners of each half. -->
    <span
      class="absolute top-3 max-w-[40%] rounded-full bg-[var(--color-surface)]/90 px-3 py-1 text-xs font-semibold text-[var(--color-success-ink)] shadow-card"
      :style="{ right: `calc(100% - ${x}px + 0.75rem)` }"
    >
      {{ healthyLabel }}
    </span>
    <span
      class="absolute top-3 max-w-[40%] rounded-full bg-[var(--color-surface)]/90 px-3 py-1 text-xs font-semibold text-[var(--color-danger-ink)] shadow-card"
      :style="{ left: `calc(${x}px + 0.75rem)` }"
    >
      {{ conditionLabel }}
    </span>

    <!-- The line itself. -->
    <span
      class="absolute inset-y-0 w-0.5 -translate-x-1/2 bg-[var(--color-surface)] shadow-[0_0_0_1px_rgb(42_35_32/0.25)]"
      :style="{ left: `${x}px` }"
      aria-hidden="true"
    />

    <!-- The handle: a 44px target, centred on the line. -->
    <button
      type="button"
      role="slider"
      class="pointer-events-auto absolute top-1/2 flex size-11 -translate-x-1/2 -translate-y-1/2 cursor-ew-resize touch-none items-center justify-center rounded-full border border-[var(--color-hairline-strong)] bg-[var(--color-surface)] text-[var(--color-ink)] shadow-[var(--shadow-overlay)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)]"
      :class="dragging ? 'scale-105' : ''"
      :style="{ left: `${x}px` }"
      :aria-label="handleLabel"
      aria-valuemin="0"
      aria-valuemax="100"
      :aria-valuenow="percent"
      :aria-valuetext="
        valueText ?? `${healthyLabel} ${percent}% · ${conditionLabel} ${100 - percent}%`
      "
      @pointerdown="onPointerDown"
      @pointermove="onPointerMove"
      @pointerup="onPointerUp"
      @pointercancel="onPointerUp"
      @keydown="onKeydown"
    >
      <Icon name="chevron-left" class="-mr-1 size-4" />
      <Icon name="chevron-right" class="-ml-1 size-4" />
    </button>
  </div>
</template>
