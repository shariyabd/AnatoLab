<script setup lang="ts">
import Icon from '@/Components/Atelier/Icon.vue'
import { UiButton, UiCard, UiSkeleton } from '@/Components/Ui'
import type { DebriefState } from '@/composables/useExamResult'
import { useI18n } from '@/i18n'
import type { ExamDebrief } from '@/types/exams'

/**
 * The Examiner's debrief (contract C3). Skeleton while it loads; the parent
 * removes the card entirely if the endpoint is missing or fails — a debrief
 * that cannot be written is simply not offered.
 */
defineProps<{ state: DebriefState; debrief: ExamDebrief | null }>()

const { t } = useI18n()
</script>

<template>
  <UiCard tone="note" padding="lg" aria-labelledby="exam-debrief-title">
    <div class="flex items-center gap-2.5">
      <span
        class="flex size-9 items-center justify-center rounded-full bg-[var(--color-surface)] text-[var(--color-accent-ink)]"
        aria-hidden="true"
      >
        <Icon name="sparkles" class="size-4.5" />
      </span>
      <h2 id="exam-debrief-title" class="atelier-display text-[1.25rem] font-semibold">
        {{ t('exams.debrief.title') }}
      </h2>
    </div>

    <div
      v-if="state !== 'ready' || debrief === null"
      class="mt-5 space-y-3"
      aria-busy="true"
      :aria-label="t('exams.debrief.writing')"
    >
      <UiSkeleton :lines="3" />
      <UiSkeleton width="60%" />
    </div>

    <div v-else class="mt-4 space-y-5">
      <p class="text-[0.9375rem] leading-relaxed">{{ debrief.summary }}</p>

      <div class="grid gap-4 sm:grid-cols-2">
        <div v-if="debrief.strengths.length > 0">
          <p class="atelier-eyebrow mb-2">{{ t('exams.debrief.strengths') }}</p>
          <ul class="space-y-1.5 text-ui" role="list">
            <li v-for="item in debrief.strengths" :key="item" class="flex gap-2">
              <Icon name="check" class="mt-0.5 size-4 shrink-0 text-[var(--color-success-ink)]" />{{
                item
              }}
            </li>
          </ul>
        </div>
        <div v-if="debrief.focus.length > 0">
          <p class="atelier-eyebrow mb-2">{{ t('exams.debrief.focus') }}</p>
          <ul class="space-y-1.5 text-ui" role="list">
            <li v-for="item in debrief.focus" :key="item" class="flex gap-2">
              <Icon name="target" class="mt-0.5 size-4 shrink-0 text-[var(--color-accent-ink)]" />{{
                item
              }}
            </li>
          </ul>
        </div>
      </div>

      <div v-if="debrief.nextSteps.length > 0" class="flex flex-wrap gap-2">
        <UiButton
          v-for="step in debrief.nextSteps"
          :key="step.href + step.title"
          :href="step.href"
          variant="secondary"
          size="sm"
          icon-right="arrow-right"
          class="h-auto! min-h-8 max-w-full shrink! rounded-2xl! py-1.5 text-left whitespace-normal!"
        >
          {{ step.title }}
        </UiButton>
      </div>
    </div>
  </UiCard>
</template>
