<script setup lang="ts">
import { nextTick, onMounted, useTemplateRef } from 'vue'
import Icon from '@/Components/Atelier/Icon.vue'
import { UiButton, UiCard } from '@/Components/Ui'
import { useI18n } from '@/i18n'
import type { AttemptVerdict } from '@/types/quiz'

/**
 * The server's verdict, the explanation, and the way on.
 *
 * Replaces the audited auto-advance (handover 18): the student reads for as
 * long as they like and moves on with Continue — focused on arrival, so Enter
 * works straight away. It only ever renders a verdict the server already
 * recorded (invariant 4).
 */
defineProps<{
  verdict: AttemptVerdict
  /** The right answer in words, when the verdict names one. */
  correctAnswer: string | null
  isLast: boolean
}>()

const { t } = useI18n()

const emit = defineEmits<{ (event: 'continue'): void }>()

const panel = useTemplateRef<HTMLElement>('panel')

onMounted(() => {
  void nextTick(() => {
    panel.value?.querySelector<HTMLButtonElement>('[data-continue]')?.focus()
  })
})
</script>

<template>
  <div ref="panel">
    <UiCard
      role="status"
      padding="sm"
      :tone="verdict.isCorrect ? 'surface' : 'note'"
      class="motion-safe:[animation:atelier-pop-in_var(--duration-base)_var(--ease-atelier)_both]"
    >
      <div class="flex items-start gap-3">
        <span
          class="flex size-9 shrink-0 items-center justify-center rounded-full"
          :class="
            verdict.isCorrect
              ? 'bg-[var(--color-success-soft)] text-[var(--color-success-ink)]'
              : 'bg-[var(--color-danger-soft)] text-[var(--color-danger-ink)]'
          "
        >
          <Icon :name="verdict.isCorrect ? 'check' : 'x'" class="size-5" />
        </span>
        <div class="min-w-0 flex-1 space-y-1.5">
          <p
            class="font-display text-[1.125rem] font-semibold"
            :class="
              verdict.isCorrect
                ? 'text-[var(--color-success-ink)]'
                : 'text-[var(--color-danger-ink)]'
            "
          >
            {{ verdict.isCorrect ? t('quiz.verdict.correct') : t('quiz.verdict.not_quite') }}
          </p>
          <p v-if="!verdict.isCorrect && correctAnswer" class="text-ui text-[var(--color-ink)]">
            {{ t('quiz.verdict.right_answer') }} <strong>{{ correctAnswer }}</strong>
          </p>
          <p
            v-if="verdict.explanation"
            class="font-body text-[0.9375rem] leading-relaxed text-[var(--color-ink-soft)]"
          >
            {{ verdict.explanation }}
          </p>
        </div>
      </div>

      <div class="mt-4 flex flex-wrap items-center gap-3">
        <UiButton data-continue icon-right="arrow-right" @click="emit('continue')">
          {{ isLast ? t('quiz.verdict.see_results') : t('quiz.verdict.continue') }}
        </UiButton>
        <span class="text-[0.75rem] text-[var(--color-ink-muted)]">
          {{ t('quiz.verdict.or_press') }}
          <kbd class="rounded border border-[var(--color-hairline-strong)] px-1">{{
            t('quiz.verdict.enter_key')
          }}</kbd>
        </span>
      </div>
    </UiCard>
  </div>
</template>
