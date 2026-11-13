<script setup lang="ts">
import { ref, useId } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import type { UiTab } from './types'

/**
 * Tabs — handover 18 (C7).
 *
 * WAI-ARIA tabs with automatic activation: arrow keys move and select,
 * Home/End jump, one tab stop for the whole list. The panel is rendered here
 * so its id/labelledby wiring cannot drift from the tab's.
 *
 * Content: a slot named after each tab's `key` (`<template #overview>`), or
 * the default slot, which receives `{ active }`.
 */
const props = withDefaults(
  defineProps<{
    tabs: readonly UiTab[]
    /** Accessible name for the tab list. */
    label: string
    variant?: 'underline' | 'pill'
  }>(),
  { variant: 'underline' },
)

const model = defineModel<string>({ required: true })

const base = `ui-tabs-${useId()}`
const buttons = ref<HTMLButtonElement[]>([])

function select(index: number): void {
  const tab = props.tabs[index]

  if (tab === undefined || tab.disabled) return

  model.value = tab.key
  buttons.value[index]?.focus()
}

function onKeydown(event: KeyboardEvent, index: number): void {
  const enabled = props.tabs.flatMap((tab, i) => (tab.disabled ? [] : [i]))
  const position = enabled.indexOf(index)
  let next: number | undefined

  if (event.key === 'ArrowRight') next = enabled[(position + 1) % enabled.length]
  else if (event.key === 'ArrowLeft')
    next = enabled[(position - 1 + enabled.length) % enabled.length]
  else if (event.key === 'Home') next = enabled[0]
  else if (event.key === 'End') next = enabled[enabled.length - 1]

  if (next !== undefined) {
    event.preventDefault()
    select(next)
  }
}
</script>

<template>
  <div>
    <div
      role="tablist"
      :aria-label="label"
      class="flex gap-1 overflow-x-auto"
      :class="
        variant === 'underline'
          ? 'border-b border-[var(--color-hairline)]'
          : 'w-fit max-w-full rounded-full bg-[var(--color-surface-sunk)] p-1'
      "
    >
      <button
        v-for="(tab, index) in tabs"
        :id="`${base}-tab-${tab.key}`"
        :key="tab.key"
        ref="buttons"
        type="button"
        role="tab"
        :aria-selected="model === tab.key ? 'true' : 'false'"
        :aria-controls="`${base}-panel-${tab.key}`"
        :tabindex="model === tab.key ? 0 : -1"
        :disabled="tab.disabled"
        class="relative inline-flex shrink-0 cursor-pointer items-center gap-2 text-ui font-medium whitespace-nowrap transition-colors duration-[var(--duration-base)] ease-[var(--ease-atelier)] disabled:cursor-not-allowed disabled:opacity-50"
        :class="
          variant === 'underline'
            ? [
                '-mb-px border-b-2 px-3 py-2.5',
                model === tab.key
                  ? 'border-[var(--color-accent-strong)] text-[var(--color-ink)]'
                  : 'border-transparent text-[var(--color-ink-soft)] hover:text-[var(--color-ink)]',
              ]
            : [
                'rounded-full px-4 py-1.5',
                model === tab.key
                  ? 'bg-[var(--color-surface)] text-[var(--color-ink)] shadow-[0_1px_2px_rgb(42_35_32/0.08)]'
                  : 'text-[var(--color-ink-soft)] hover:text-[var(--color-ink)]',
              ]
        "
        @click="select(index)"
        @keydown="onKeydown($event, index)"
      >
        <Icon v-if="tab.icon" :name="tab.icon" class="size-4" />
        {{ tab.label }}
        <span
          v-if="tab.badge !== undefined"
          class="rounded-full bg-[var(--color-surface-sunk)] px-1.5 text-[0.6875rem] text-[var(--color-ink-soft)] tabular-nums"
        >
          {{ tab.badge }}
        </span>
      </button>
    </div>

    <div
      :id="`${base}-panel-${model}`"
      :key="model"
      role="tabpanel"
      :aria-labelledby="`${base}-tab-${model}`"
      tabindex="0"
      class="atelier-fade-in pt-5 focus-visible:rounded-tile"
    >
      <slot :name="model" :active="model">
        <slot :active="model" />
      </slot>
    </div>
  </div>
</template>
