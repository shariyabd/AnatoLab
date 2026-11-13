<script setup lang="ts">
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import type { LessonStep, ObjectivePayload, StructureDto } from '@/types/lessons'

/**
 * "What you will learn" — PRD §8 step 1.
 *
 * Takes `structures` it does not use, because every step component takes the
 * same two props. That uniformity is what lets StepRenderer dispatch through a
 * lookup table instead of a chain of `v-if`s in the template (invariant 8).
 */
const props = defineProps<{ step: LessonStep; structures: readonly StructureDto[] }>()

const payload = props.step.payload as ObjectivePayload

const { t } = useI18n()
</script>

<template>
  <div class="space-y-5">
    <p class="font-body text-[1.0625rem] leading-relaxed text-[var(--color-ink)]">
      {{ payload.body }}
    </p>

    <div
      v-if="payload.outcomes.length > 0"
      class="rounded-tile bg-[var(--color-surface-sunk)] px-5 py-4"
    >
      <h3 class="atelier-eyebrow mb-3">{{ t('lessons.steps.outcomes_heading') }}</h3>

      <ul class="space-y-2.5">
        <li
          v-for="(outcome, index) in payload.outcomes"
          :key="index"
          class="flex gap-3 text-ui leading-relaxed text-[var(--color-ink)]"
        >
          <Icon
            name="check-circle"
            class="mt-0.5 size-4.5 shrink-0 text-[var(--color-accent-strong)]"
          />
          <span>{{ outcome }}</span>
        </li>
      </ul>
    </div>
  </div>
</template>
