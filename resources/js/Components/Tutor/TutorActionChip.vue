<script setup lang="ts">
import { computed } from 'vue'
import { UiButton } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { TutorActionPayload } from '@/types/tutor'

/**
 * Under a tutor reply that moved the 3D model (handover 21): "Show me again",
 * and an offer to open any simulation the reply suggested.
 *
 * A simulation is only ever offered, never opened for the student: the link
 * goes nowhere until it is clicked. The replay button is a plain button, so a
 * keyboard user reaches it like any other; nothing here moves focus.
 */
const props = withDefaults(
  defineProps<{
    actions: readonly TutorActionPayload[]
    /** False where no viewer is listening; only simulation offers show then. */
    replayable?: boolean
  }>(),
  { replayable: false },
)

const emit = defineEmits<{
  replay: []
}>()

const { t } = useI18n()

const SLUG = /^[a-z0-9][a-z0-9-]{0,99}$/

const simulations = computed(() =>
  props.actions
    .filter((action) => action.type === 'simulate')
    .map((action) => action.simulationSlug)
    .filter((slug): slug is string => typeof slug === 'string' && SLUG.test(slug)),
)

/** Anything the model can show; a simulation offer alone has nothing to replay. */
const canReplay = computed(
  () => props.replayable && props.actions.some((action) => action.type !== 'simulate'),
)
</script>

<template>
  <div
    v-if="canReplay || simulations.length > 0"
    class="flex flex-wrap items-center gap-1.5"
    data-tutor-actions
  >
    <UiButton
      v-if="canReplay"
      variant="soft"
      size="sm"
      icon="play"
      :aria-label="t('tutor-actions.chip.replay_aria')"
      data-tutor-replay
      @click="emit('replay')"
    >
      {{ t('tutor-actions.chip.replay') }}
    </UiButton>
    <UiButton
      v-for="slug in simulations"
      :key="slug"
      variant="ghost"
      size="sm"
      icon="activity"
      :href="`/simulations/${slug}`"
      :aria-label="t('tutor-actions.offer.simulation_aria', { slug })"
      data-simulation-offer
    >
      {{ t('tutor-actions.offer.simulation') }}
    </UiButton>
  </div>
</template>
