<script setup lang="ts">
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'

/**
 * A one-line confirmation for the Explore panel's actions — "Added 8
 * structures to your flashcards", or why that did not happen.
 *
 * Announced politely (`role="status"`): it is the consequence of a click the
 * student just made, never an interruption. The live region is always in the
 * DOM so the message is read when it appears; the page owns the timer.
 */
defineProps<{
  message: string | null
  tone: 'success' | 'danger' | 'info'
}>()

defineEmits<{ (event: 'dismiss'): void }>()

const { t } = useI18n()

const ICONS = { success: 'check-circle', danger: 'alert', info: 'info' } as const
const INK = {
  success: 'text-[var(--color-success-ink)]',
  danger: 'text-[var(--color-danger-ink)]',
  info: 'text-[var(--color-info-ink)]',
} as const
</script>

<template>
  <div
    class="pointer-events-none fixed inset-x-4 bottom-4 z-40 flex justify-center sm:bottom-6"
    role="status"
    aria-live="polite"
  >
    <div
      v-if="message"
      class="atelier-rise-in pointer-events-auto flex max-w-md items-center gap-2.5 rounded-full border border-[var(--color-hairline)] bg-[var(--color-surface)] py-2 pl-4 pr-2 text-ui text-[var(--color-ink)] shadow-[var(--shadow-overlay)]"
    >
      <Icon :name="ICONS[tone]" class="size-4 shrink-0" :class="INK[tone]" />
      <span class="min-w-0">{{ message }}</span>
      <button
        type="button"
        class="shrink-0 cursor-pointer rounded-full p-1.5 text-[var(--color-ink-muted)] transition-colors hover:bg-[var(--color-surface-sunk)] hover:text-[var(--color-ink)]"
        :aria-label="t('explore.toast.dismiss')"
        @click="$emit('dismiss')"
      >
        <Icon name="close" class="size-3.5" />
      </button>
    </div>
  </div>
</template>
