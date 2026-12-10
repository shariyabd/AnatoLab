<script setup lang="ts">
import { computed } from 'vue'
import ExamQuestionCard from '@/Components/Exam/ExamQuestionCard.vue'
import PracticeFeedbackCard from '@/Components/Exam/PracticeFeedbackCard.vue'
import { UiButton } from '@/Components/Ui'
import { examErrorText } from '@/composables/useExamApi'
import { useExamSession } from '@/composables/useExamSession'
import { useI18n } from '@/i18n'
import type { ExamResult, ExamSession, StructureDto } from '@/types/exams'

/**
 * The tour's closing check (handover 31): an ordinary practice session,
 * answered one question at a time and submitted through the assessments API.
 *
 * No correctness lives here. The verdict for each answer is whatever the
 * `answer` response carried; the score is whatever `submit` returned.
 */
const props = defineProps<{ session: ExamSession }>()

const emit = defineEmits<{ submitted: [result: ExamResult] }>()

const { t } = useI18n()
const exam = useExamSession(props.session)

const organ = computed(() => {
  const slug = exam.current.value?.organSlug
  return slug === undefined ? null : (props.session.organs[slug] ?? null)
})
const structures = computed<readonly StructureDto[]>(() => organ.value?.structures ?? [])
const correctStructureName = computed(() => {
  const id = exam.currentFeedback.value?.correctStructureId
  if (id === undefined || id === null) return null
  return structures.value.find((structure) => structure.id === id)?.name ?? null
})
const errorText = computed(() => examErrorText(exam.error.value, t))

async function submit(): Promise<void> {
  const result = await exam.submit()
  if (result !== null) emit('submitted', result)
}

function onContinue(): void {
  if (exam.isLast.value) {
    void submit()
    return
  }
  exam.next()
}
</script>

<template>
  <section class="space-y-4" data-tour-assessment>
    <ExamQuestionCard
      v-if="exam.current.value && exam.result.value === null"
      :question="exam.current.value"
      :number="exam.index.value + 1"
      :total="exam.total"
      :structures="structures"
      :choice="exam.choices[exam.current.value.id]"
      :disabled="exam.locked.value || exam.saving.value"
      :saving="exam.saving.value"
      :feedback="exam.currentFeedback.value"
      :practice="exam.isPractice"
      :organ-name="organ?.name ?? null"
      @choose-option="(optionId: string) => exam.answer({ optionId })"
      @choose-structure="(structureId: string) => exam.answer({ structureId })"
      @submit-text="(text: string) => exam.answer({ text })"
    />

    <PracticeFeedbackCard
      v-if="exam.currentFeedback.value && exam.result.value === null"
      :key="`feedback-${exam.current.value?.id}`"
      :feedback="exam.currentFeedback.value"
      :is-last="exam.isLast.value"
      :correct-structure-name="correctStructureName"
      @continue="onContinue"
    />

    <p v-if="errorText" role="alert" class="text-[0.875rem] text-[var(--color-danger-ink)]">
      {{ errorText }}
    </p>

    <div v-if="exam.result.value" role="status" data-tour-assessment-result>
      <p class="font-display text-[1.125rem] font-semibold">
        {{
          t('tours.assessment.score', {
            correct: exam.result.value.score,
            total: exam.result.value.maxScore,
          })
        }}
      </p>
    </div>

    <UiButton
      v-else-if="exam.answeredCount.value === exam.total && !exam.currentFeedback.value"
      :loading="exam.submitting.value"
      data-tour-assessment-submit
      @click="submit"
    >
      {{ t('tours.assessment.submit') }}
    </UiButton>
  </section>
</template>
