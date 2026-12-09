<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from '@/i18n'
import { useLearningMode } from '@/composables/useLearningMode'

/**
 * A structure's text, by learning mode — handover 24.
 *
 * - explorer: `explorerDescription`, falling back to `description`;
 * - student: `description` (today's product);
 * - advanced: `description`, then the name with its TA term in italic Latin
 *   and the `advancedNotes` when there are any.
 *
 * Display only. The mode texts arrive with the structure detail request, so
 * until it lands every mode shows the standard description.
 */
const props = defineProps<{
  name: string
  taTerm: string | null
  description: string | null
  explorerDescription?: string | null
  advancedNotes?: string | null
}>()

const { t } = useI18n()
const { mode } = useLearningMode()

const text = computed(() =>
  mode.value === 'explorer' ? (props.explorerDescription ?? props.description) : props.description,
)

const showsAdvanced = computed(
  () =>
    mode.value === 'advanced' && (props.taTerm !== null || (props.advancedNotes ?? null) !== null),
)

const simplified = computed(
  () => mode.value === 'explorer' && (props.explorerDescription ?? null) !== null,
)
</script>

<template>
  <div v-if="text || showsAdvanced" :data-mode-term="mode" class="space-y-3">
    <p
      v-if="text"
      class="font-body text-body text-[var(--color-ink-soft)]"
      :data-simplified="simplified ? 'true' : undefined"
    >
      {{ text }}
    </p>

    <div v-if="showsAdvanced" class="rounded-tile bg-[var(--color-surface-sunk)] p-3">
      <p class="text-ui text-[var(--color-ink)]">
        <span class="font-medium">{{ name }}</span>
        <template v-if="taTerm">
          <span aria-hidden="true"> · </span>
          <span class="sr-only">{{ t('learning-mode.term.latin') }}: </span>
          <i lang="la" class="font-body">{{ taTerm }}</i>
        </template>
      </p>
      <template v-if="advancedNotes">
        <p class="mt-2 text-label uppercase text-[var(--color-ink-soft)]">
          {{ t('learning-mode.term.notes') }}
        </p>
        <p class="mt-1 font-body text-body text-[var(--color-ink-soft)]">{{ advancedNotes }}</p>
      </template>
    </div>
  </div>
</template>
