<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, useId } from 'vue'

/**
 * A text tooltip — handover 18 (C7).
 *
 * Shows on hover (after a short delay) and on keyboard focus, hides on Escape,
 * and is wired to the trigger with `aria-describedby` so its text is read as
 * the trigger's description. It supplements a label, never replaces one: an
 * icon-only button still needs its own `aria-label`.
 *
 * The default slot is the trigger; its first element receives the
 * describedby attribute.
 */
const props = withDefaults(
  defineProps<{
    text: string
    placement?: 'top' | 'bottom' | 'left' | 'right'
    /** Hover delay in ms. Focus shows immediately. */
    delay?: number
  }>(),
  { placement: 'top', delay: 250 },
)

const id = `ui-tooltip-${useId()}`
const visible = ref(false)
const root = ref<HTMLElement | null>(null)
let timer: ReturnType<typeof setTimeout> | null = null

function show(immediate = false): void {
  if (timer !== null) clearTimeout(timer)

  if (immediate) {
    visible.value = true

    return
  }

  timer = setTimeout(() => {
    visible.value = true
  }, props.delay)
}

function hide(): void {
  if (timer !== null) clearTimeout(timer)
  timer = null
  visible.value = false
}

function onKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape') hide()
}

onMounted(() => {
  const trigger = root.value?.firstElementChild

  if (trigger instanceof HTMLElement) {
    const existing = trigger.getAttribute('aria-describedby')
    trigger.setAttribute('aria-describedby', existing ? `${existing} ${id}` : id)
  }
})

onBeforeUnmount(hide)

const POSITION = {
  top: 'bottom-full left-1/2 mb-2 -translate-x-1/2',
  bottom: 'top-full left-1/2 mt-2 -translate-x-1/2',
  left: 'right-full top-1/2 mr-2 -translate-y-1/2',
  right: 'left-full top-1/2 ml-2 -translate-y-1/2',
} as const
</script>

<template>
  <span
    ref="root"
    class="relative inline-flex"
    @mouseenter="show()"
    @mouseleave="hide"
    @focusin="show(true)"
    @focusout="hide"
    @keydown="onKeydown"
  >
    <slot />
    <span
      :id="id"
      role="tooltip"
      class="pointer-events-none absolute z-50 w-max max-w-[16rem] rounded-lg bg-[var(--color-ink)] px-2.5 py-1.5 text-[0.75rem] leading-snug font-medium text-[var(--color-paper)] shadow-[var(--shadow-rail)] transition-opacity duration-[var(--duration-quick)]"
      :class="[POSITION[placement], visible ? 'opacity-100' : 'opacity-0']"
      :aria-hidden="visible ? undefined : 'true'"
    >
      {{ text }}
    </span>
  </span>
</template>
