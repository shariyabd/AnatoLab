<script setup lang="ts">
import Icon from '@/Components/Atelier/Icon.vue'
import { useI18n } from '@/i18n'
import type { ExamQuestion, PracticeFeedback } from '@/types/exams'

/**
 * The question grid: one numbered tile per question, showing at a glance
 * which are answered, which are flagged, and where the student is.
 *
 * State is never colour alone — answered tiles are filled, flagged ones carry
 * a flag glyph, the current one a ring — and each tile's accessible name
 * spells it out ("Question 4, answered, flagged").
 */
const props = defineProps<{
  questions: readonly ExamQuestion[]
  index: number
  answered: Readonly<Record<string, boolean>>
  flagged: Readonly<Record<string, boolean>>
  /** Practice mode: tiles also show right / wrong once graded. */
  feedback?: Readonly<Record<string, PracticeFeedback>>
}>()

const emit = defineEmits<{ go: [index: number] }>()

const { t, n } = useI18n()

function describe(question: ExamQuestion, position: number): string {
  const parts = [t('exams.navigator.question', { number: position + 1 })]
  const verdict = props.feedback?.[question.id]
  if (verdict !== undefined) {
    parts.push(verdict.wasCorrect ? t('exams.navigator.correct') : t('exams.navigator.incorrect'))
  } else {
    parts.push(
      props.answered[question.id]
        ? t('exams.navigator.answered')
        : t('exams.navigator.not_answered'),
    )
  }
  if (props.flagged[question.id]) parts.push(t('exams.navigator.flagged'))
  if (position === props.index) parts.push(t('exams.navigator.current'))

  return parts.join(', ')
}

function tileClass(question: ExamQuestion, position: number): string[] {
  const verdict = props.feedback?.[question.id]
  const classes: string[] = []

  if (verdict !== undefined) {
    classes.push(
      verdict.wasCorrect
        ? 'bg-[var(--color-success-soft)] text-[var(--color-success-ink)] border-transparent'
        : 'bg-[var(--color-danger-soft)] text-[var(--color-danger-ink)] border-transparent',
    )
  } else if (props.answered[question.id]) {
    classes.push('bg-[var(--color-ink)] text-[var(--color-paper)] border-transparent')
  } else {
    classes.push(
      'bg-[var(--color-surface)] text-[var(--color-ink-soft)] border-[var(--color-hairline-strong)]',
    )
  }

  if (position === props.index) {
    classes.push(
      'ring-2 ring-[var(--color-accent-strong)] ring-offset-2 ring-offset-[var(--color-surface)]',
    )
  }

  return classes
}
</script>

<template>
  <nav :aria-label="t('exams.navigator.label')">
    <ol class="grid grid-cols-[repeat(auto-fill,minmax(2.5rem,1fr))] gap-2">
      <li v-for="(question, position) in questions" :key="question.id">
        <button
          type="button"
          class="relative flex size-10 w-full cursor-pointer items-center justify-center rounded-tile border text-ui font-semibold tabular-nums transition-[transform,background-color] duration-[var(--duration-quick)] hover:-translate-y-px motion-reduce:transform-none"
          :class="tileClass(question, position)"
          :aria-label="describe(question, position)"
          :aria-current="position === index ? 'step' : undefined"
          @click="emit('go', position)"
        >
          {{ n(position + 1) }}
          <span
            v-if="flagged[question.id]"
            class="absolute -right-1 -top-1 flex size-4.5 items-center justify-center rounded-full bg-[var(--color-warning-soft)] text-[var(--color-warning-ink)] ring-2 ring-[var(--color-surface)]"
            aria-hidden="true"
          >
            <Icon name="flag" class="size-2.5" :weight="2.4" />
          </span>
        </button>
      </li>
    </ol>

    <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-1.5 text-[0.75rem] text-[var(--color-ink-soft)]">
      <template v-if="feedback">
        <li class="inline-flex items-center gap-1.5">
          <span class="size-3 rounded-sm bg-[var(--color-success-ink)]" aria-hidden="true" />
          {{ t('exams.navigator.legend_correct') }}
        </li>
        <li class="inline-flex items-center gap-1.5">
          <span class="size-3 rounded-sm bg-[var(--color-danger-ink)]" aria-hidden="true" />
          {{ t('exams.navigator.legend_incorrect') }}
        </li>
      </template>
      <li v-else class="inline-flex items-center gap-1.5">
        <span class="size-3 rounded-sm bg-[var(--color-ink)]" aria-hidden="true" />
        {{ t('exams.navigator.legend_answered') }}
      </li>
      <li class="inline-flex items-center gap-1.5">
        <span
          class="size-3 rounded-sm border border-[var(--color-hairline-strong)] bg-[var(--color-surface)]"
          aria-hidden="true"
        />
        {{ t('exams.navigator.legend_open') }}
      </li>
      <li class="inline-flex items-center gap-1.5">
        <Icon name="flag" class="size-3 text-[var(--color-warning-ink)]" />
        {{ t('exams.navigator.legend_flagged') }}
      </li>
    </ul>
  </nav>
</template>
