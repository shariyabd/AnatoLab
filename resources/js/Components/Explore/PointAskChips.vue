<script setup lang="ts">
import { usePointAsk, type PointAskChip } from '@/composables/usePointAsk'
import { useI18n } from '@/i18n'
import type { PendingQuestion } from '@/types/tutor'

/**
 * Point-and-Ask (handover 22): six questions about the selected structure,
 * one tap each. Presentational — it emits the question; the page sends it
 * through the tutor panel. Renders nothing with no selection.
 *
 * Each chip is a real button in a labelled group, so Tab reaches every one,
 * and each is at least 44px tall for touch.
 */
const props = withDefaults(
  defineProps<{
    structureId: string | number | null
    organSlug?: string | null
    /** The selected structure's name, for the group label. */
    structureName?: string | null
    disabled?: boolean
  }>(),
  { organSlug: null, structureName: null, disabled: false },
)

const emit = defineEmits<{
  (event: 'ask', question: PendingQuestion): void
}>()

const { t } = useI18n()
const { chips } = usePointAsk()

function tap(chip: PointAskChip): void {
  if (props.disabled || props.structureId === null) return
  emit('ask', { intent: chip.intent, text: chip.text })
}
</script>

<template>
  <div
    v-if="structureId !== null"
    role="group"
    class="flex flex-col gap-2"
    data-point-ask
    :aria-label="t('point-ask.chips.aria', { name: structureName ?? '' })"
  >
    <p v-if="structureName" class="text-label text-[var(--color-ink-muted)]">
      {{ t('point-ask.chips.heading', { name: structureName }) }}
    </p>
    <div class="flex flex-wrap gap-2">
      <button
        v-for="chip in chips"
        :key="chip.intent"
        type="button"
        class="inline-flex min-h-11 cursor-pointer items-center rounded-full border border-[var(--color-hairline)] bg-[var(--color-surface)] px-3.5 py-2 text-sm text-[var(--color-ink)] transition-colors hover:bg-[var(--color-surface-sunk)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)] disabled:cursor-not-allowed disabled:opacity-60"
        :data-intent="chip.intent"
        :disabled="disabled"
        @click="tap(chip)"
      >
        {{ chip.label }}
      </button>
    </div>
  </div>
</template>
