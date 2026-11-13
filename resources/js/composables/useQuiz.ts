/**
 * One round of a quiz: the order, the timing, the answer round-trip, the score.
 *
 * All HTTP lives here so no component queries anything (invariant 8), and —
 * more importantly — so there is exactly one place that could be tempted to
 * decide whether an answer was right. It never does: `answer()` posts what the
 * student picked and waits for the server's verdict
 * (docs/architecture.md §5.4 rule 2). Nothing in this file compares an id to
 * an answer, because nothing in this file has ever seen one.
 *
 * Behaviours worth stating:
 *
 * - **Fisher–Yates**, so every question is asked once per round in a fresh
 *   order. A `sort(() => Math.random() - 0.5)` is not a shuffle: it is biased
 *   and, with some comparison sorts, not even a permutation.
 * - **The student moves on, not a timer** (handover 18). The audited version
 *   dwelt 1.2 s on a hit and 2.4 s on a miss and then advanced by itself; a
 *   learner still reading the explanation was marched on regardless. The
 *   verdict now stays until `advance()` is called — the page's Continue
 *   button, or Enter.
 * - **Timing starts when the question appears**, not when the round does.
 * - **Every verdict is kept for the end-of-round review**, in words: what was
 *   answered, what was right, and why. It is assembled from the server's own
 *   verdicts, so it exists only for questions already graded.
 */

import { computed, ref, shallowRef } from 'vue'
import { useI18n } from '@/i18n'
import type { AttemptVerdict, QuizDto, QuizQuestion, QuizReviewItem } from '@/types/quiz'

export type QuizPhase = 'answering' | 'revealing' | 'finished'

export interface QuizRoundOptions {
  /**
   * Milliseconds elapsed, injected for tests.
   *
   * `performance.now()` in a jsdom test with fake timers does not advance, and
   * a test that cannot control the clock ends up asserting nothing about it.
   */
  readonly now?: () => number
}

export function useQuiz(quiz: QuizDto, options: QuizRoundOptions = {}) {
  const now = options.now ?? (() => performance.now())
  const { t } = useI18n()

  /** `shallowRef`: questions are plain frozen objects from a page prop. */
  const order = shallowRef<readonly QuizQuestion[]>(shuffle(quiz.questions))
  const index = ref(0)
  const phase = ref<QuizPhase>(quiz.questions.length === 0 ? 'finished' : 'answering')
  const verdict = shallowRef<AttemptVerdict | null>(null)
  const error = ref<string | null>(null)
  const correctCount = ref(0)
  const answeredCount = ref(0)
  const hintShown = ref(false)
  const hintUsed = ref(false)
  /** The round so far, one entry per graded answer, for the end-of-round review. */
  const history = shallowRef<readonly QuizReviewItem[]>([])

  let startedAt = now()

  const total = computed(() => order.value.length)
  /**
   * Null once the round is over, not "the last question, still".
   *
   * The page branches on this to swap the question card for the summary, so a
   * finished round that still reports a current question renders a quiz the
   * student cannot answer and no summary at all.
   */
  const current = computed<QuizQuestion | null>(() =>
    phase.value === 'finished' ? null : (order.value[index.value] ?? null),
  )
  const isLast = computed(() => index.value >= total.value - 1)

  /** A verdict is on screen and the student may move on. */
  const canContinue = computed(() => phase.value === 'revealing' && verdict.value !== null)

  /** What the student clicked on the model, for the red flash on a miss. */
  const lastPickedStructureId = shallowRef<string | null>(null)

  /**
   * The structure the viewer should reveal in green, if any.
   *
   * Exposed as state rather than fired as a callback so the page can drive the
   * viewer from a `watch` and a test can assert the value without a spy.
   */
  const reveal = computed<{ picked: string | null; correct: string | null } | null>(() => {
    if (verdict.value === null) return null
    return { picked: lastPickedStructureId.value, correct: verdict.value.correctStructureId }
  })

  function beginQuestion(): void {
    verdict.value = null
    lastPickedStructureId.value = null
    hintShown.value = false
    hintUsed.value = false
    error.value = null
    startedAt = now()
  }

  function showHint(): void {
    hintShown.value = true
    // Sticky for the rest of the question: a hint that has been read cannot be
    // un-read, and mastery penalises hinted attempts (docs/architecture.md §10).
    hintUsed.value = true
  }

  /**
   * Move past a graded question. A no-op until the verdict is in: advancing
   * mid-grading would drop an answer the server is still recording.
   */
  function advance(): void {
    if (!canContinue.value) return

    if (isLast.value) {
      phase.value = 'finished'
      return
    }

    index.value += 1
    phase.value = 'answering'
    beginQuestion()
  }

  function restart(): void {
    order.value = shuffle(quiz.questions)
    index.value = 0
    correctCount.value = 0
    answeredCount.value = 0
    history.value = []
    phase.value = quiz.questions.length === 0 ? 'finished' : 'answering'
    beginQuestion()
  }

  /**
   * Post one answer and reveal what the server says about it.
   *
   * `selectedStructureId` and `selectedOptionId` are sent as given. Which of
   * them is meaningful for this question is the server's business — sending
   * only the field the client thinks applies would make the client's idea of
   * the question type load-bearing.
   */
  async function answer(pick: {
    structureId?: string | null
    optionId?: string | null
    text?: string
  }): Promise<void> {
    const question = current.value

    if (question === null || phase.value !== 'answering') return

    phase.value = 'revealing'
    lastPickedStructureId.value = pick.structureId ?? null
    error.value = null

    try {
      const response = await fetch(`/api/v1/quizzes/${quiz.slug}/attempt`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': csrfToken(),
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({
          questionId: Number(question.id),
          selectedStructureId: pick.structureId == null ? null : Number(pick.structureId),
          selectedOptionId: pick.optionId == null ? null : Number(pick.optionId),
          answerText: pick.text ?? null,
          timeSpentMs: Math.max(0, Math.round(now() - startedAt)),
          hintUsed: hintUsed.value,
        }),
      })

      if (!response.ok) {
        error.value = await messageFor(response, t)
        // Back to answering: the attempt was never recorded, so the student
        // has not spent it and may try again.
        phase.value = 'answering'
        return
      }

      const payload = (await response.json()) as { data: AttemptVerdict }
      verdict.value = payload.data
      answeredCount.value += 1
      if (payload.data.isCorrect) correctCount.value += 1

      history.value = [
        ...history.value,
        {
          question,
          wasCorrect: payload.data.isCorrect,
          yourAnswer: answerLabel(question, pick),
          correctAnswer: correctLabel(question, payload.data),
          explanation: payload.data.explanation,
          hintUsed: hintUsed.value,
        },
      ]
    } catch {
      // fetch rejects only for a transport failure — it resolves on 4xx and
      // 5xx. So this really is "the network went away".
      error.value = t('quiz.errors.network')
      phase.value = 'answering'
    }
  }

  /** What was answered, in words. */
  function answerLabel(
    question: QuizQuestion,
    pick: { structureId?: string | null; optionId?: string | null; text?: string },
  ): string | null {
    if (pick.optionId != null) {
      return question.options.find((option) => option.id === pick.optionId)?.label ?? null
    }

    if (pick.structureId != null) {
      return (
        quiz.organ.structures.find((structure) => structure.id === pick.structureId)?.name ?? null
      )
    }

    const text = pick.text?.trim() ?? ''

    return text === '' ? null : text
  }

  /** The right answer, in words — only ever read off a verdict already returned. */
  function correctLabel(question: QuizQuestion, graded: AttemptVerdict): string | null {
    if (graded.correctOptionId !== null) {
      return question.options.find((option) => option.id === graded.correctOptionId)?.label ?? null
    }

    if (graded.correctStructureId !== null) {
      return (
        quiz.organ.structures.find((structure) => structure.id === graded.correctStructureId)
          ?.name ?? null
      )
    }

    return null
  }

  return {
    // state
    order,
    index,
    total,
    current,
    phase,
    verdict,
    reveal,
    error,
    correctCount,
    answeredCount,
    hintShown,
    hintUsed,
    history,
    canContinue,
    isLast,

    // commands
    answer,
    showHint,
    advance,
    restart,
  }
}

function csrfToken(): string {
  return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''
}

/**
 * Fisher–Yates, in place on a copy.
 *
 * Every element has an equal chance of every position, which a comparator
 * shuffle does not give you (docs/project-context.md §2.4).
 */
function shuffle<T>(items: readonly T[]): readonly T[] {
  const shuffled = [...items]

  for (let i = shuffled.length - 1; i > 0; i -= 1) {
    const j = Math.floor(Math.random() * (i + 1))
    const a = shuffled[i]
    const b = shuffled[j]
    // `noUncheckedIndexedAccess` is on: both reads are in range by
    // construction, and this is how that is proved rather than asserted.
    if (a !== undefined && b !== undefined) {
      shuffled[i] = b
      shuffled[j] = a
    }
  }

  return shuffled
}

/** Turns a failed response into something a student can act on. */
async function messageFor(response: Response, t: (key: string) => string): Promise<string> {
  if (response.status === 429) return t('quiz.errors.rate')
  if (response.status === 401 || response.status === 419) return t('quiz.errors.session')
  if (response.status === 404) return t('quiz.errors.gone')

  let message: string | null = null

  try {
    const body = (await response.json()) as { message?: string; errors?: Record<string, string[]> }
    message = Object.values(body.errors ?? {})[0]?.[0] ?? body.message ?? null
  } catch {
    message = null
  }

  return message ?? t('quiz.errors.generic')
}
