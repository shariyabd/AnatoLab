<script setup lang="ts" generic="T extends string | number">
import { ref } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import type { UiOption } from './types'

/**
 * A segmented control — handover 18 (C7).
 *
 * One choice among a few (practice / exam, x / y / z). Radio-group semantics:
 * one tab stop, arrow keys move and select, Home/End jump. The selected
 * segment lifts onto a white chip with the card shadow.
 */
const props = withDefaults(
  defineProps<{
    options: ReadonlyArray<UiOption<T>>
    /** Accessible name for the group. */
    label: string
    size?: 'sm' | 'md'
    block?: boolean
  }>(),
  { size: 'md', block: false },
)

const model = defineModel<T>({ required: true })

const buttons = ref<HTMLButtonElement[]>([])

function enabledIndexes(): number[] {
  return props.options.flatMap((option, index) => (option.disabled ? [] : [index]))
}

function select(index: number): void {
  const option = props.options[index]

  if (option === undefined || option.disabled) return

  model.value = option.value
  buttons.value[index]?.focus()
}

function onKeydown(event: KeyboardEvent, index: number): void {
  const enabled = enabledIndexes()
  const position = enabled.indexOf(index)
  let next: number | undefined

  if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
    next = enabled[(position + 1) % enabled.length]
  } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
    next = enabled[(position - 1 + enabled.length) % enabled.length]
  } else if (event.key === 'Home') {
    next = enabled[0]
  } else if (event.key === 'End') {
    next = enabled[enabled.length - 1]
  }

  if (next !== undefined) {
    event.preventDefault()
    select(next)
  }
}
</script>

<template>
  <div
    role="radiogroup"
    :aria-label="label"
    class="inline-flex gap-0.5 rounded-full bg-[var(--color-surface-sunk)] p-1"
    :class="block ? 'flex w-full' : ''"
  >
    <button
      v-for="(option, index) in options"
      :key="option.value"
      ref="buttons"
      type="button"
      role="radio"
      :aria-checked="model === option.value ? 'true' : 'false'"
      :tabindex="model === option.value ? 0 : -1"
      :disabled="option.disabled"
      class="inline-flex cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-full font-medium transition-[background-color,color,box-shadow] duration-[var(--duration-base)] ease-[var(--ease-atelier)] disabled:cursor-not-allowed disabled:opacity-50"
      :class="[
        size === 'sm' ? 'h-7 px-3 text-[0.8125rem]' : 'h-8 px-4 text-ui',
        block ? 'flex-1' : '',
        model === option.value
          ? 'bg-[var(--color-surface)] text-[var(--color-ink)] shadow-[0_1px_2px_rgb(42_35_32/0.08),0_2px_8px_rgb(42_35_32/0.06)]'
          : 'text-[var(--color-ink-soft)] hover:text-[var(--color-ink)]',
      ]"
      @click="select(index)"
      @keydown="onKeydown($event, index)"
    >
      <Icon v-if="option.icon" :name="option.icon" class="size-4" />
      {{ option.label }}
    </button>
  </div>
</template>
