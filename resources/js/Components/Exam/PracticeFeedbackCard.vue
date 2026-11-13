<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiButton } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { PracticeFeedback } from '@/types/exams'

/**
 * Practice mode's verdict, and the explicit way on.
 *
 * There is no auto-advance: the student reads the explanation for as long as
 * they need and presses Continue. Focus moves to the card when it appears so a
 * keyboard or screen-reader user lands on the verdict, not on a stale option.
 */
const props = defineProps<{
  feedback: PracticeFeedback
  isLast: boolean
  /** Human name of the correct structure, when the server gave its id. */
  correctStructureName?: string | null
}>()

const emit = defineEmits<{ continue: [] }>()

const { t } = useI18n()

// A label that is a full sentence already ends in a stop; do not add a second.
const answer = computed(() => (props.correctStructureName ?? props.feedback.correctLabel).trim())

/**
 * "The answer is {answer}" split around the answer so it can be bold. A full
 * stop (or দাঁড়ি) closes the sentence unless the label already ends in one.
 */
const answerSentence = computed<readonly (string | null)[]>(() => {
  const stop = /[.!?।]$/.test(answer.value) ? '' : t('exams.feedback.stop')
  const [before = '', after = ''] = t('exams.feedback.the_answer_is').split('{answer}')

  return [before, null, `${after}${stop}`].filter((part) => part !== '')
})

const root = ref<HTMLElement | null>(null)

onMounted(() => root.value?.focus())
</script>

<template>
  <div
    ref="root"
    tabindex="-1"
    role="status"
    class="exam-feedback rounded-card border-2 p-5 shadow-[var(--shadow-lift)] outline-none sm:p-6"
    :class="
      feedback.wasCorrect
        ? 'border-[var(--color-success-ink)] bg-[var(--color-success-soft)]'
        : 'border-[var(--color-danger-ink)] bg-[var(--color-danger-soft)]'
    "
  >
    <div class="flex items-start gap-3.5">
      <span
        class="flex size-10 shrink-0 items-center justify-center rounded-full text-[var(--color-on-accent)]"
        :class="
          feedback.wasCorrect ? 'bg-[var(--color-success-ink)]' : 'bg-[var(--color-danger-ink)]'
        "
        aria-hidden="true"
      >
        <Icon :name="feedback.wasCorrect ? 'check' : 'x'" class="size-5" :weight="2.2" />
      </span>
      <div class="min-w-0 flex-1 space-y-2">
        <p
          class="atelier-display text-[1.25rem] font-semibold"
          :class="
            feedback.wasCorrect
              ? 'text-[var(--color-success-ink)]'
              : 'text-[var(--color-danger-ink)]'
          "
        >
          {{ feedback.wasCorrect ? t('exams.feedback.correct') : t('exams.feedback.not_quite') }}
        </p>
        <p v-if="!feedback.wasCorrect" class="text-ui text-[var(--color-ink)]">
          <template v-for="(part, index) in answerSentence" :key="index">
            <strong v-if="part === null" class="font-semibold">{{ answer }}</strong>
            <template v-else>{{ part }}</template>
          </template>
        </p>
        <p v-if="feedback.explanation" class="text-ui leading-relaxed text-[var(--color-ink-soft)]">
          {{ feedback.explanation }}
        </p>
      </div>
    </div>

    <div class="mt-5 flex justify-end">
      <UiButton :icon-right="isLast ? 'flag' : 'arrow-right'" @click="emit('continue')">
        {{ isLast ? t('exams.feedback.finish') : t('exams.feedback.continue') }}
      </UiButton>
    </div>
  </div>
</template>

<style scoped>
@media (prefers-reduced-motion: no-preference) {
  .exam-feedback {
    animation: atelier-pop-in var(--duration-base) var(--ease-atelier) both;
  }
}
</style>
