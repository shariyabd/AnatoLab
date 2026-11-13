<script setup lang="ts">
import { computed, useSlots } from 'vue'
import { Link } from '@inertiajs/vue3'
import Icon from '@/Components/Atelier/Icon.vue'
import { playCue, type SoundCue } from '@/lib/sound'
import type { UiButtonVariant, UiSize } from './types'

/**
 * The button — handover 18 (C7).
 *
 * `primary` is accent-strong under a white label (4.68:1), never white on
 * --color-accent (3.12:1): that pairing was behind most of the audit's
 * contrast failures. `href` renders an Inertia Link with the same look, so a
 * navigation that looks like a button is still a link to assistive tech.
 *
 * Icon-only buttons (an `icon` and no slot content) render square; they must
 * be given an `aria-label`, which falls through to the element.
 *
 * Micro-interactions: a 1px hover lift on filled variants and a press scale.
 * Both are transforms, so the global reduced-motion rule in app.css flattens
 * them to instant, and `motion-reduce:` removes the movement entirely.
 */
const props = withDefaults(
  defineProps<{
    variant?: UiButtonVariant
    size?: UiSize
    /** Renders an Inertia <Link>. */
    href?: string | null
    type?: 'button' | 'submit' | 'reset'
    loading?: boolean
    disabled?: boolean
    /** Leading Atelier icon name. */
    icon?: string | null
    /** Trailing Atelier icon name. */
    iconRight?: string | null
    /** Full width. */
    block?: boolean
    /** Optional synthesised cue on click (respects the global mute). */
    sound?: SoundCue | null
  }>(),
  {
    variant: 'primary',
    size: 'md',
    href: null,
    type: 'button',
    loading: false,
    disabled: false,
    icon: null,
    iconRight: null,
    block: false,
    sound: null,
  },
)

const emit = defineEmits<{ click: [event: MouseEvent] }>()

const slots = useSlots()
const iconOnly = computed(() => slots.default === undefined && props.icon !== null)
const inert = computed(() => props.disabled || props.loading)

const VARIANTS: Record<UiButtonVariant, string> = {
  primary:
    'bg-[var(--color-accent-strong)] text-[var(--color-on-accent)] shadow-[0_1px_2px_rgb(42_35_32/0.08),0_6px_16px_-6px_rgb(192_81_60/0.55)] hover:bg-[var(--color-accent-deep)] hover:-translate-y-px',
  secondary:
    'border border-[var(--color-hairline-strong)] bg-[var(--color-surface)] text-[var(--color-ink)] hover:bg-[var(--color-surface-sunk)] hover:-translate-y-px',
  ghost:
    'text-[var(--color-ink-soft)] hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)]',
  danger:
    'bg-[var(--color-danger-ink)] text-[var(--color-on-accent)] hover:brightness-90 hover:-translate-y-px',
  soft: 'bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)] hover:bg-[color-mix(in_srgb,var(--color-accent-soft)_82%,var(--color-accent))]',
}

const SIZES: Record<UiSize, { text: string; square: string; icon: string }> = {
  sm: { text: 'h-8 gap-1.5 px-3 text-[0.8125rem]', square: 'size-8', icon: 'size-3.5' },
  md: { text: 'h-10 gap-2 px-4.5 text-ui', square: 'size-10', icon: 'size-4' },
  lg: { text: 'h-12 gap-2.5 px-6 text-[0.9375rem]', square: 'size-12', icon: 'size-5' },
}

const classes = computed(() => [
  'relative inline-flex shrink-0 select-none items-center justify-center rounded-full font-medium whitespace-nowrap',
  'transition-[transform,background-color,box-shadow,color,filter] duration-[var(--duration-quick)] ease-[var(--ease-atelier)]',
  'active:scale-[0.97] motion-reduce:transform-none',
  VARIANTS[props.variant],
  iconOnly.value ? SIZES[props.size].square : SIZES[props.size].text,
  props.block ? 'w-full' : '',
  inert.value ? 'pointer-events-none opacity-55' : 'cursor-pointer',
])

function onClick(event: MouseEvent): void {
  if (inert.value) {
    event.preventDefault()

    return
  }

  if (props.sound !== null) playCue(props.sound)

  emit('click', event)
}
</script>

<template>
  <Link v-if="href !== null && !inert" :href="href" :class="classes" @click="onClick">
    <Icon v-if="icon" :name="icon" :class="SIZES[size].icon" />
    <slot />
    <Icon v-if="iconRight" :name="iconRight" :class="SIZES[size].icon" />
  </Link>

  <button
    v-else
    :type="type"
    :class="classes"
    :disabled="inert"
    :aria-busy="loading ? 'true' : undefined"
    @click="onClick"
  >
    <Icon v-if="loading" name="loader" :class="[SIZES[size].icon, 'animate-spin']" />
    <Icon v-else-if="icon" :name="icon" :class="SIZES[size].icon" />
    <slot />
    <Icon v-if="iconRight && !loading" :name="iconRight" :class="SIZES[size].icon" />
  </button>
</template>
