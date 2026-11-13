<script setup lang="ts">
import Icon from '@/Components/Atelier/Icon.vue'

/**
 * An honest empty state — handover 18 (C7).
 *
 * Says what is missing and what to do about it. The icon sits on a soft accent
 * disc; the title is display serif, the description body serif, and actions go
 * in the `actions` slot (usually one UiButton).
 */
withDefaults(
  defineProps<{
    title: string
    description?: string | null
    icon?: string
    /** `compact` for an empty panel inside a card. */
    compact?: boolean
  }>(),
  { description: null, icon: 'sparkles', compact: false },
)
</script>

<template>
  <div
    class="flex flex-col items-center text-center"
    :class="compact ? 'gap-2 px-4 py-8' : 'gap-3 px-6 py-14'"
  >
    <span
      class="flex items-center justify-center rounded-full bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]"
      :class="compact ? 'size-11' : 'size-14'"
      aria-hidden="true"
    >
      <Icon :name="icon" :class="compact ? 'size-5' : 'size-6'" />
    </span>
    <h3 class="font-display font-semibold" :class="compact ? 'text-[1.125rem]' : 'text-[1.375rem]'">
      {{ title }}
    </h3>
    <p v-if="description" class="max-w-md font-body text-[var(--color-ink-soft)]">
      {{ description }}
    </p>
    <slot />
    <div v-if="$slots.actions" class="mt-2 flex flex-wrap items-center justify-center gap-2">
      <slot name="actions" />
    </div>
  </div>
</template>
