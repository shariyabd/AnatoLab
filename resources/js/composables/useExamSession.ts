/**
 * One sitting of an assessment session — handover 18, contract C2.
 *
 * Holds navigation (index, flags), what the student has chosen for each
 * question, and — in practice mode — the feedback the server sent back. It
 * never decides whether an answer is right: it has never seen an answer key,
 * because `ExamSession` does not carry one (invariant 4).
 *
 * **Exam mode** records every choice as soon as it is made, and a changed mind
 * is simply posted again; nothing is revealed until submit. **Practice mode**
 * commits once per question and shows the verdict; the student moves on with
 * an explicit Continue — there is no auto-advance.
 *
 * Flags: toggling a flag on an answered question re-posts that answer with
 * `flagged`, so the server's copy stays in step. A flag on an unanswered
 * question is kept locally until it is answered (the answers endpoint needs an
 * answer to attach it to).
 */

import { computed, reactive, ref, shallowRef } from 'vue'
import { examApi, ExamApiError, wireId, type ExamApi } from '@/composables/useExamApi'
import type {
  AnswerPayload,
  ExamQuestion,
  ExamResult,
  ExamSession,
  IntegrityEventType,
  PracticeFeedback,
} from '@/types/exams'

export interface LocalAnswer {
  optionId?: string | null
  structureId?: string | null
  text?: string | null
}

export interface ExamSessionOptions {
  api?: ExamApi
  now?: () => number
}

export function useExamSession(session: ExamSession, options: ExamSessionOptions = {}) {
  const api = options.api ?? examApi
  const now = options.now ?? (() => Date.now())
  const isPractice = session.mode === 'practice'

  const questions = session.questions
  const total = questions.length
  const index = ref(0)

  /** What the student chose, per question id. */
  const choices = reactive<Record<string, LocalAnswer>>({})
  /** Answered according to the server (seeded from the session) or locally. */
  const answered = reactive<Record<string, boolean>>({})
  const flagged = reactive<Record<string, boolean>>({})
  const feedback = reactive<Record<string, PracticeFeedback>>({})
  /** Time on each question, accumulated across visits. */
  const spentMs: Record<string, number> = {}

  for (const question of questions) {
    const state = session.answers[question.id]
    answered[question.id] = state?.answered ?? false
    flagged[question.id] = state?.flagged ?? false
  }

  const saving = ref(false)
  const submitting = ref(false)
  const error = ref<string | null>(null)
  const result = shallowRef<ExamResult | null>(null)

  let shownAt = now()

  const current = computed<ExamQuestion | null>(() => questions[index.value] ?? null)
  const answeredCount = computed(() => questions.filter((q) => answered[q.id]).length)
  const flaggedCount = computed(() => questions.filter((q) => flagged[q.id]).length)
  const unansweredCount = computed(() => total - answeredCount.value)
  const currentFeedback = computed<PracticeFeedback | null>(() =>
    current.value === null ? null : (feedback[current.value.id] ?? null),
  )
  const correctSoFar = computed(
    () => Object.values(feedback).filter((entry) => entry.wasCorrect).length,
  )
  const isFirst = computed(() => index.value <= 0)
  const isLast = computed(() => index.value >= total - 1)
  /** Practice: a question with feedback is locked. Exam: always editable until submit. */
  const locked = computed(
    () =>
      submitting.value ||
      result.value !== null ||
      (isPractice && current.value !== null && feedback[current.value.id] !== undefined),
  )

  function bankTime(): void {
    const question = current.value
    if (question === null) return
    const at = now()
    spentMs[question.id] = (spentMs[question.id] ?? 0) + Math.max(0, at - shownAt)
    shownAt = at
  }

  function goTo(target: number): void {
    if (target < 0 || target >= total || target === index.value) return
    bankTime()
    index.value = target
    error.value = null
  }

  const next = (): void => goTo(index.value + 1)
  const prev = (): void => goTo(index.value - 1)

  function payloadFor(question: ExamQuestion, choice: LocalAnswer): AnswerPayload {
    bankTime()

    return {
      question_id: wireId(question.id),
      selected_option_id: choice.optionId == null ? null : wireId(choice.optionId),
      selected_structure_id: choice.structureId == null ? null : wireId(choice.structureId),
      answer_text: choice.text ?? null,
      time_spent_ms: Math.round(spentMs[question.id] ?? 0),
      hint_used: false,
      flagged: flagged[question.id] ?? false,
    }
  }

  /**
   * Record a choice for the current question. Resolves to the practice
   * feedback, or null in exam mode (and on failure, with `error` set).
   */
  async function answer(choice: LocalAnswer): Promise<PracticeFeedback | null> {
    const question = current.value
    if (question === null || locked.value) return null

    const previous = choices[question.id]
    choices[question.id] = { ...choice }
    saving.value = true
    error.value = null

    try {
      const response = await api.answer(session.id, payloadFor(question, choice))
      answered[question.id] = true

      if (response.feedback !== undefined) {
        feedback[question.id] = response.feedback

        return response.feedback
      }

      return null
    } catch (caught) {
      // Not recorded: restore what the server still holds, so the UI never
      // shows a choice as saved when it was not.
      if (previous === undefined) delete choices[question.id]
      else choices[question.id] = previous
      error.value = messageOf(caught)

      return null
    } finally {
      saving.value = false
    }
  }

  async function toggleFlag(): Promise<void> {
    const question = current.value
    if (question === null || result.value !== null) return

    flagged[question.id] = !flagged[question.id]

    if (isPractice) return

    // Exam mode: an answered question re-sends its answer with the flag; an
    // unanswered one sends the flag alone — C2's exam branch treats a body
    // with no selection as a flag-only update and grades nothing.
    const choice = choices[question.id]
    const payload: AnswerPayload =
      answered[question.id] && choice !== undefined
        ? payloadFor(question, choice)
        : {
            question_id: wireId(question.id),
            time_spent_ms: 0,
            hint_used: false,
            flagged: flagged[question.id] ?? false,
          }

    try {
      await api.answer(session.id, payload)
    } catch {
      // The flag is a navigation aid; the local copy is what the navigator
      // shows, so a failed sync is not worth interrupting the exam over.
    }
  }

  async function submit(): Promise<ExamResult | null> {
    if (submitting.value || result.value !== null) return result.value

    bankTime()
    submitting.value = true
    error.value = null

    try {
      result.value = await api.submit(session.id)

      return result.value
    } catch (caught) {
      error.value = messageOf(caught)

      return null
    } finally {
      submitting.value = false
    }
  }

  /**
   * Start the server's clock for a proctored exam (after the consent check).
   * Resolves to the seconds left, or null when the request failed — the
   * server then starts the clock on the first answer instead.
   */
  async function begin(): Promise<number | null> {
    try {
      const fresh = await api.begin(session.id)
      shownAt = now()

      return fresh.remainingSeconds
    } catch {
      return null
    }
  }

  function reportIntegrity(
    type: IntegrityEventType,
    detail: Record<string, unknown>,
  ): Promise<void> {
    return api.integrity(session.id, type, detail)
  }

  return {
    session,
    isPractice,
    questions,
    total,
    index,
    current,
    choices,
    answered,
    flagged,
    feedback,
    currentFeedback,
    answeredCount,
    flaggedCount,
    unansweredCount,
    correctSoFar,
    isFirst,
    isLast,
    locked,
    saving,
    submitting,
    error,
    result,
    goTo,
    next,
    prev,
    answer,
    toggleFlag,
    submit,
    begin,
    reportIntegrity,
  }
}

export type ExamSessionState = ReturnType<typeof useExamSession>

function messageOf(caught: unknown): string {
  if (caught instanceof ExamApiError) return caught.message

  return 'exams.errors.generic'
}
