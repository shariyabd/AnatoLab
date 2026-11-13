<script setup lang="ts">
import { ref } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import type { LessonStep, ReflectionPayload, StructureDto } from '@/types/lessons'

/**
 * The reflection question — PRD §8 step 6.
 *
 * Deliberately local and unsaved. There is nothing to grade here (this lane
 * grades nothing at all — docs/handovers/06-lessons.md) and no table this lane
 * owns to store free text in, so the answer lives in the textarea for as long
 * as the page does. Saying so in the hint is better than implying a save that
 * never happens.
 */
const props = defineProps<{ step: LessonStep; structures: readonly StructureDto[] }>()

const payload = props.step.payload as ReflectionPayload

const { t } = useI18n()

const answer = ref('')
const fieldId = `reflection-${String(props.step.index)}`
</script>

<template>
  <div class="space-y-3">
    <label :for="fieldId" class="block font-display text-[1.25rem] leading-snug font-semibold">
      {{ payload.prompt }}
    </label>

    <textarea
      :id="fieldId"
      v-model="answer"
      rows="5"
      :placeholder="payload.placeholder"
      class="w-full rounded-tile border border-[var(--color-hairline-strong)] bg-[var(--color-surface)] px-4 py-3 font-body text-body leading-relaxed text-[var(--color-ink)] placeholder:text-[var(--color-ink-muted)] focus-visible:border-[var(--color-accent-strong)] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[var(--color-accent-strong)]/30"
    />

    <p class="flex items-center gap-2 text-[0.8125rem] text-[var(--color-ink-soft)]">
      <Icon name="lock" class="size-3.5" />
      {{ t('lessons.steps.reflection_private') }}
    </p>
  </div>
</template>
