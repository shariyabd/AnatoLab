<script setup lang="ts">
import SectionLabel from '@/Components/Atelier/SectionLabel.vue'

/**
 * The top of every page — handover 18 (C7).
 *
 * Eyebrow (the atelier SectionLabel motif), a display-serif h1, a body-serif
 * lead, and an `actions` slot that sits to the right on wide screens and
 * wraps beneath on narrow ones. One h1 per page: this is it.
 *
 * Slots: `eyebrow` (replaces the text eyebrow), `actions`, default (anything
 * that belongs under the lead — filters, a meta row).
 */
withDefaults(
  defineProps<{
    title: string
    eyebrow?: string | null
    lead?: string | null
    /** A body-system colour for the eyebrow's leading dot. */
    dotColor?: string | null
    /** h1 on a page; lower only where the header is shown inside another page. */
    headingTag?: 'h1' | 'h2' | 'h3'
  }>(),
  { eyebrow: null, lead: null, dotColor: null, headingTag: 'h1' },
)
</script>

<template>
  <header
    class="atelier-rise-in mb-8 flex flex-col gap-5 sm:mb-10 lg:flex-row lg:items-end lg:justify-between"
  >
    <div class="min-w-0 max-w-3xl">
      <slot name="eyebrow">
        <SectionLabel v-if="eyebrow" :dot-color="dotColor">{{ eyebrow }}</SectionLabel>
      </slot>
      <component
        :is="headingTag"
        class="mt-2 font-display text-[2.125rem] leading-[1.08] font-semibold tracking-[-0.015em] sm:text-display"
      >
        {{ title }}
      </component>
      <p v-if="lead" class="mt-3 font-body text-subtitle text-[var(--color-ink-soft)]">
        {{ lead }}
      </p>
      <slot />
    </div>

    <div v-if="$slots.actions" class="flex shrink-0 flex-wrap items-center gap-2">
      <slot name="actions" />
    </div>
  </header>
</template>
