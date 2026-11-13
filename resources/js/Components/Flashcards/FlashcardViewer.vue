<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useAnatomyViewer } from '@/composables/useAnatomyViewer'
import { UiSkeleton } from '@/Components/Ui'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import type { DueFlashcardDto } from '@/types/flashcards'

/**
 * The 3D side of a flashcard: the card's organ, flown to its structure.
 *
 * Quiz mode, so a stray click on another dot cannot move the highlight off
 * the structure being asked about, and labels off so the model does not
 * answer the question. While the front of the card is showing, the viewer's
 * hover chip is hidden too (`concealNames`) — it would name any structure the
 * pointer drifts over.
 *
 * Talks to the viewer only through useAnatomyViewer (invariant 3).
 */
const props = defineProps<{
  organ: DueFlashcardDto['organ']
  structureId: string
  concealNames: boolean
}>()

const { t, locale } = useI18n()

const container = ref<HTMLElement | null>(null)
const organRef = computed(() => props.organ)

const viewer = useAnatomyViewer({
  container,
  organ: organRef,
  initialMode: 'quiz',
  structureIndexLabel: computed(() => t('explore.stage.structure_index')),
})

async function frame(): Promise<void> {
  await viewer.loadOrgan(props.organ)
  if (viewer.failure.value !== null) return
  viewer.setLabelsVisible(false)
  await viewer.focusStructure(props.structureId)
}

watch(
  () => [props.organ, props.structureId, viewer.isReady.value] as const,
  ([, , ready]) => {
    if (ready) void frame()
  },
  { immediate: true },
)

function retry(): void {
  void frame()
}
</script>

<template>
  <div
    class="flashcard-viewer relative h-full min-h-[16rem] overflow-hidden rounded-card bg-[var(--color-surface-sunk)]"
    :class="{ 'flashcard-viewer--conceal': concealNames }"
  >
    <div ref="container" class="absolute inset-0" />

    <div
      v-if="viewer.isLoading.value && viewer.isAvailable.value"
      class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center gap-3 p-8"
      aria-busy="true"
    >
      <UiSkeleton width="55%" height="55%" rounded="card" />
      <p class="text-[0.8125rem] text-[var(--color-ink-muted)]">
        {{
          t('review.viewer.loading', {
            organ: locale === 'en' ? organ.name.toLowerCase() : organ.name,
          })
        }}
      </p>
    </div>

    <div
      v-if="!viewer.isAvailable.value || viewer.failure.value !== null"
      class="absolute inset-0 flex flex-col items-center justify-center gap-3 p-8 text-center"
      role="status"
    >
      <span
        class="flex size-11 items-center justify-center rounded-full bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]"
        aria-hidden="true"
      >
        <Icon name="cube" class="size-5" />
      </span>
      <p class="max-w-xs text-[0.875rem] text-[var(--color-ink-soft)]">
        {{ t('review.viewer.unavailable') }}
      </p>
      <button
        v-if="viewer.isAvailable.value"
        type="button"
        class="text-[0.8125rem] font-medium text-[var(--color-accent-ink)] underline underline-offset-2"
        @click="retry"
      >
        {{ t('review.viewer.retry') }}
      </button>
    </div>

    <p
      class="pointer-events-none absolute bottom-3 left-3 rounded-full bg-[var(--color-surface)]/90 px-3 py-1 text-[0.75rem] font-medium text-[var(--color-ink-soft)] shadow-card"
    >
      {{ organ.name }}
    </p>
  </div>
</template>

<style scoped>
.flashcard-viewer--conceal :deep(.anatomy-viewer__hover-chip),
.flashcard-viewer--conceal :deep(.anatomy-viewer__labels) {
  display: none !important;
}
</style>
