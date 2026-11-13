<script setup lang="ts">
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import type { SimulationActionDto } from '@/types/simulations'

/**
 * What the student can do to the simulation.
 *
 * Displays only (invariant 8): it renders labels it was given and emits an id.
 * It has no idea what any action does, because the page it lives on does not
 * either — the effects table never leaves the server.
 *
 * Each action is a full-width card-button (handover 18 Atelier restyle); the
 * last one applied is marked so the student can see which lever they pulled.
 */
const { t } = useI18n()

defineProps<{
  actions: readonly SimulationActionDto[]
  disabled: boolean
  accentColor: string
  /** The action behind the current step, if any. */
  activeId?: string | null
}>()

defineEmits<{
  (event: 'apply', actionId: string): void
}>()
</script>

<template>
  <section aria-labelledby="simulation-actions">
    <h2 id="simulation-actions" class="text-label uppercase text-[var(--color-ink-soft)]">
      {{ t('simulations.actions.heading') }}
    </h2>

    <ul class="mt-3 space-y-2.5">
      <li v-for="action in actions" :key="action.id">
        <button
          type="button"
          :disabled="disabled"
          :aria-pressed="activeId === action.id ? 'true' : 'false'"
          class="group flex w-full cursor-pointer items-start gap-3 rounded-tile border bg-[var(--color-surface)] px-4 py-3 text-left shadow-card transition-[transform,border-color,box-shadow] duration-[var(--duration-base)] ease-[var(--ease-atelier)] hover:-translate-y-px hover:border-[var(--color-hairline-strong)] hover:shadow-[var(--shadow-lift)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-strong)] disabled:cursor-not-allowed disabled:opacity-60 motion-reduce:transform-none"
          :class="
            activeId === action.id
              ? 'border-[var(--color-accent-strong)]'
              : 'border-[var(--color-hairline)]'
          "
          @click="$emit('apply', action.id)"
        >
          <span
            class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full"
            :style="{ backgroundColor: `color-mix(in srgb, ${accentColor} 16%, transparent)` }"
            aria-hidden="true"
          >
            <Icon name="zap" class="size-4 text-[var(--color-ink)]" />
          </span>
          <span class="min-w-0">
            <span class="block text-ui font-medium text-[var(--color-ink)]">{{
              action.label
            }}</span>
            <span
              v-if="action.description"
              class="mt-0.5 block text-[0.8125rem] leading-relaxed text-[var(--color-ink-soft)]"
            >
              {{ action.description }}
            </span>
          </span>
        </button>
      </li>
    </ul>
  </section>
</template>
