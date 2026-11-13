<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '@/i18n'

/**
 * The veil over the stage while the body streams in. Progress is the library's
 * aggregate fraction (bytes folded in), so the bar moves smoothly; the caption
 * counts parts (layers, and any organ placed from its own model).
 */
const props = defineProps<{
  progress: number
  loaded: number
  total: number
}>()

const { t } = useI18n()

const percent = computed(() => Math.round(Math.min(1, Math.max(0, props.progress)) * 100))
const total = computed(() => Math.max(props.total, 1))
const current = computed(() => Math.min(props.loaded + 1, total.value))
</script>

<template>
  <div
    class="pointer-events-none absolute inset-0 z-10 flex items-center justify-center bg-[color-mix(in_srgb,var(--color-paper)_55%,transparent)] atelier-fade-in"
    data-testid="atlas-loading"
  >
    <div
      class="w-[min(18rem,80%)] rounded-card bg-[var(--color-surface)] p-5 text-center shadow-[var(--shadow-lift)]"
      role="status"
      aria-live="polite"
    >
      <p class="font-display text-[1.125rem] font-semibold text-[var(--color-ink)]">
        {{ t('atlas.loading.title') }}
      </p>
      <p class="mt-1 text-ui text-[var(--color-ink-soft)]">
        {{ t('atlas.loading.caption', { current, total }) }}
      </p>
      <div
        class="mt-4 h-1.5 overflow-hidden rounded-full bg-[var(--color-surface-sunk)]"
        role="progressbar"
        :aria-label="t('atlas.loading.progress_label')"
        :aria-valuenow="percent"
        aria-valuemin="0"
        aria-valuemax="100"
      >
        <div
          class="h-full rounded-full bg-[var(--color-accent-strong)] transition-[width] duration-[var(--duration-base)] ease-[var(--ease-atelier)]"
          :style="{ width: `${percent}%` }"
        />
      </div>
    </div>
  </div>
</template>
