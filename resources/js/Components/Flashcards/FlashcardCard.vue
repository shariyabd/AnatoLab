<script setup lang="ts">
import { computed } from 'vue'
import { UiBadge, UiButton, type UiButtonVariant } from '@/Components/Ui'
import Icon from '@/Components/Atelier/Icon.vue'
import { FLASHCARD_GRADES, type FlashcardGrade } from '@/types/flashcards'
import { useI18n } from '@/i18n'
import { flashcardText } from './format'
import type { SessionCard } from './useFlashcardSession'

/**
 * The card itself: a CSS 3D flip between the prompt and the answer.
 *
 * Both faces share one grid cell so the card is as tall as its taller face and
 * never jumps on flip. The hidden face is `inert` and `aria-hidden`, so a
 * screen reader and the Tab key only ever meet the side that is showing. Under
 * reduced motion the rotation is instant (the global rule zeroes transitions).
 *
 * The grade previews come from the server's scheduler (`card.intervals`); this
 * component formats them and computes nothing.
 */
const props = defineProps<{
  card: SessionCard
  flipped: boolean
  submitting: boolean
}>()

const emit = defineEmits<{
  flip: []
  grade: [grade: FlashcardGrade]
}>()

const i18n = useI18n()
const { t, locale } = i18n
const text = flashcardText(i18n)

/** `key` is the keyboard key, which stays a Latin digit in every locale. */
const GRADE_META: Record<FlashcardGrade, { key: string; variant: UiButtonVariant; dot: string }> = {
  again: { key: '1', variant: 'secondary', dot: 'var(--color-danger-ink)' },
  hard: { key: '2', variant: 'secondary', dot: 'var(--color-warning-ink)' },
  good: { key: '3', variant: 'primary', dot: 'var(--color-on-accent)' },
  easy: { key: '4', variant: 'soft', dot: 'var(--color-success-ink)' },
}

const question = computed(() =>
  props.card.prompt === 'function'
    ? t('review.card.function_question', {
        // English runs the name into a sentence ("the left ventricle");
        // Bangla has no case to change.
        name:
          locale.value === 'en'
            ? props.card.structure.name.toLowerCase()
            : props.card.structure.name,
      })
    : t('review.card.identify_question'),
)

const hint = computed(() =>
  props.card.prompt === 'function'
    ? t('review.card.function_hint')
    : t('review.card.identify_hint'),
)

function gradeLabel(grade: FlashcardGrade): string {
  return t(`review.grades.${grade}`)
}
</script>

<template>
  <div class="flashcard [perspective:1600px]">
    <div
      class="flashcard__inner grid transition-transform duration-[600ms] ease-[var(--ease-atelier)] [transform-style:preserve-3d] motion-reduce:transition-none"
      :class="flipped ? '[transform:rotateY(180deg)]' : ''"
    >
      <!-- Front -->
      <section
        class="flashcard__face col-start-1 row-start-1 flex min-h-[20rem] flex-col rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface)] p-6 shadow-card [backface-visibility:hidden] sm:p-8"
        :aria-hidden="flipped"
        :inert="flipped || undefined"
        :aria-label="t('review.card.question_label')"
      >
        <div class="flex items-center justify-between gap-3">
          <p class="text-label uppercase text-[var(--color-ink-soft)]">
            {{ card.organ.name }}
          </p>
          <UiBadge v-if="card.isNew" tone="accent" size="sm">{{ t('review.card.new') }}</UiBadge>
          <UiBadge v-else-if="card.lapses > 0" tone="warning" size="sm">{{
            t('review.card.relearning')
          }}</UiBadge>
        </div>

        <div class="my-auto py-8 text-center">
          <span
            class="mx-auto mb-5 flex size-14 items-center justify-center rounded-full bg-[var(--color-accent-soft)] text-[var(--color-accent-ink)]"
            aria-hidden="true"
          >
            <Icon :name="card.prompt === 'function' ? 'lightbulb' : 'crosshair'" class="size-6" />
          </span>
          <h2 class="font-display text-[1.625rem] leading-tight font-semibold sm:text-[1.875rem]">
            {{ question }}
          </h2>
          <p class="mx-auto mt-3 max-w-sm font-body text-[var(--color-ink-soft)]">{{ hint }}</p>
        </div>

        <UiButton block size="lg" icon="rotate" @click="emit('flip')">
          {{ t('review.card.show_answer') }}
          <kbd
            class="ml-2 hidden rounded border border-current px-1.5 opacity-75 text-[0.6875rem] font-medium sm:inline"
            >{{ t('review.keys.space') }}</kbd
          >
        </UiButton>
      </section>

      <!-- Back -->
      <section
        class="flashcard__face col-start-1 row-start-1 flex min-h-[20rem] flex-col rounded-card border border-[var(--color-hairline)] bg-[var(--color-surface)] p-6 shadow-card [backface-visibility:hidden] [transform:rotateY(180deg)] sm:p-8"
        :aria-hidden="!flipped"
        :inert="!flipped || undefined"
        :aria-label="t('review.card.answer_label')"
      >
        <p class="text-label uppercase text-[var(--color-ink-soft)]">{{ card.organ.name }}</p>
        <h2 class="mt-2 font-display text-[1.75rem] leading-tight font-semibold sm:text-[2rem]">
          {{ card.structure.name }}
        </h2>
        <p
          v-if="card.structure.taTerm"
          class="mt-1 font-body text-[0.9375rem] text-[var(--color-ink-muted)] italic"
        >
          {{ card.structure.taTerm }}
        </p>

        <dl class="mt-5 space-y-4">
          <div v-if="card.structure.function">
            <dt class="text-label uppercase text-[var(--color-ink-soft)]">
              {{ t('review.card.function') }}
            </dt>
            <dd class="mt-1 font-body text-[var(--color-ink)]">{{ card.structure.function }}</dd>
          </div>
          <div v-if="card.structure.description">
            <dt class="text-label uppercase text-[var(--color-ink-soft)]">
              {{ t('review.card.about') }}
            </dt>
            <dd class="mt-1 line-clamp-5 font-body text-[var(--color-ink-soft)]">
              {{ card.structure.description }}
            </dd>
          </div>
        </dl>

        <div class="mt-auto pt-6">
          <p class="mb-3 text-center text-[0.8125rem] text-[var(--color-ink-muted)]">
            {{ t('review.card.how_well') }}
          </p>
          <div
            class="grid grid-cols-2 gap-2 sm:grid-cols-4"
            role="group"
            :aria-label="t('review.card.grade_group')"
          >
            <UiButton
              v-for="grade in FLASHCARD_GRADES"
              :key="grade"
              :variant="GRADE_META[grade].variant"
              block
              :disabled="submitting"
              :aria-label="
                t('review.card.grade_aria', {
                  grade: gradeLabel(grade),
                  interval: text.intervalLong(card.intervals[grade]),
                  key: GRADE_META[grade].key,
                })
              "
              :aria-keyshortcuts="GRADE_META[grade].key"
              @click="emit('grade', grade)"
            >
              <span class="flex flex-col items-center leading-tight">
                <span class="flex items-center gap-1.5">
                  <span
                    class="size-1.5 rounded-full"
                    :style="{ backgroundColor: GRADE_META[grade].dot }"
                    aria-hidden="true"
                  />
                  {{ gradeLabel(grade) }}
                </span>
                <span class="text-[0.75rem] font-normal opacity-80 tabular-nums">
                  {{ text.interval(card.intervals[grade]) }}
                </span>
              </span>
            </UiButton>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>
