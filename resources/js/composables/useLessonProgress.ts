import { ref, shallowRef, type InjectionKey } from 'vue'
import type {
  KnowledgeCheckAnswer,
  KnowledgeCheckVerdict,
  LessonProgressDto,
} from '@/types/lessons'

/**
 * What a knowledge-check step needs from the page: a way to send an answer,
 * and the answers already given, so leaving a step and coming back does not
 * forget the verdict. Provided by Pages/Lessons/Show.vue, injected by
 * Components/Lessons/Steps/KnowledgeCheckStep.vue — the step table gives every
 * step the same two props, so this travels by injection instead.
 */
export interface KnowledgeCheckBridge {
  readonly answers: Readonly<{ value: Readonly<Record<number, KnowledgeCheckAnswer>> }>
  check(stepIndex: number, optionId: string): Promise<KnowledgeCheckVerdict>
}

export const KNOWLEDGE_CHECK_KEY: InjectionKey<KnowledgeCheckBridge> = Symbol('knowledge-check')

/**
 * Thrown by `checkKnowledge`. `key` is an i18n key (lang/<locale>/ui/lessons.json)
 * for a sentence a student can act on; the component that shows it calls `t()`.
 */
export class KnowledgeCheckError extends Error {
  constructor(readonly key: string) {
    super(key)
  }
}

/**
 * The lesson page's only route to the server.
 *
 * All HTTP lives here so no component queries anything (invariant 8), and so
 * both writes share one error path. Neither write is allowed to interrupt the
 * lesson: a student who loses their connection halfway through should keep
 * reading, not meet a dialog. Failures therefore surface as a quiet flag the
 * page can mention, never as a thrown error.
 *
 * The client sends the step it reached, never a percentage. Percentages are
 * derived from the lesson's own step count server-side, which is what stops a
 * client claiming 100% on step one (docs/architecture.md §5.4 rule 2).
 */
export function useLessonProgress(slug: string) {
  const progress = shallowRef<LessonProgressDto | null>(null)
  const isSaving = ref(false)
  /** Non-fatal by construction: the lesson reads fine without a saved row. */
  const failed = ref(false)

  /**
   * Guards against an out-of-order response. Clicking quickly through four
   * steps must not leave step two's row on screen because it answered last.
   */
  let requestToken = 0

  /** The furthest step already sent, so re-reading a step is not a re-post. */
  let highWaterMark = -1

  function csrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''
  }

  async function post(url: string, body: Record<string, unknown>): Promise<void> {
    const token = ++requestToken
    isSaving.value = true

    try {
      const response = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': csrfToken(),
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify(body),
      })

      if (!response.ok) throw new Error(`HTTP ${String(response.status)}`)

      const payload = (await response.json()) as { data: LessonProgressDto }

      if (token === requestToken) {
        progress.value = payload.data
        failed.value = false
      }
    } catch {
      // Swallowed on purpose: the student is mid-lesson and there is nothing
      // for them to do about it. The page shows a quiet note instead
      // (docs/engineering.md §11 item 7).
      if (token === requestToken) failed.value = true
    } finally {
      if (token === requestToken) isSaving.value = false
    }
  }

  /** Fire-and-forget: the caller advances the step regardless of the result. */
  function reachStep(stepIndex: number): void {
    if (stepIndex <= highWaterMark) return
    highWaterMark = stepIndex

    void post(`/api/v1/lessons/${encodeURIComponent(slug)}/progress`, { stepIndex })
  }

  /** Resolves true once the server has the lesson recorded as completed. */
  async function complete(): Promise<boolean> {
    await post(`/api/v1/lessons/${encodeURIComponent(slug)}/complete`, {})

    return progress.value?.status === 'completed'
  }

  /** Knowledge-check answers already graded this visit, by step index. */
  const answers = shallowRef<Readonly<Record<number, KnowledgeCheckAnswer>>>({})

  /**
   * Send one knowledge-check answer and wait for the server's verdict.
   *
   * The client sends the option id and nothing else; whether it was right is
   * decided server-side from the question's own key (invariant 4). Unlike the
   * progress writes this one *does* surface failure — the student is waiting
   * on the answer — as a KnowledgeCheckError with a readable message.
   */
  async function checkKnowledge(
    stepIndex: number,
    optionId: string,
  ): Promise<KnowledgeCheckVerdict> {
    let response: Response

    try {
      response = await fetch(
        `/api/v1/lessons/${encodeURIComponent(slug)}/steps/${String(stepIndex)}/check`,
        {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
          },
          credentials: 'same-origin',
          body: JSON.stringify({ option: Number(optionId) }),
        },
      )
    } catch {
      throw new KnowledgeCheckError('lessons.check.error_network')
    }

    if (!response.ok) {
      throw new KnowledgeCheckError(
        response.status === 419 || response.status === 401
          ? 'lessons.check.error_session'
          : response.status === 429
            ? 'lessons.check.error_rate'
            : 'lessons.check.error_generic',
      )
    }

    const payload = (await response.json()) as { data: KnowledgeCheckVerdict }
    answers.value = { ...answers.value, [stepIndex]: { optionId, verdict: payload.data } }

    return payload.data
  }

  /** Seeds the high-water mark from the row the page was rendered with. */
  function prime(existing: LessonProgressDto | null, stepCount: number): void {
    progress.value = existing

    if (existing === null || stepCount === 0) return

    highWaterMark = Math.round((existing.progressPercent / 100) * stepCount) - 1
  }

  return { progress, isSaving, failed, reachStep, complete, prime, answers, checkKnowledge }
}
