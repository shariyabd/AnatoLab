/**
 * The tutor panel's only route to the server.
 *
 * All HTTP lives here so no component queries anything (invariant 8), and so
 * the three endpoints share one error path. That error path matters more than
 * usual: a provider outage must degrade into a sentence a 14-year-old can act
 * on, never a status code (docs/architecture.md §14, PRD §40).
 *
 * Handover 18 (C3): the transcript is kept per organ. Switching structure
 * inside an organ keeps the thread and inserts a small divider; switching
 * organ parks the thread and brings back the one for the new organ, so the
 * student can come back to what they were asking about the heart.
 */

import { computed, ref, shallowRef } from 'vue'
import { useTutorI18n } from '@/composables/useTutorI18n'
import type {
  TutorAskContext,
  TutorConversation,
  TutorEntry,
  TutorReply,
  TutorSubject,
  TutorTask,
  TutorTurn,
} from '@/types/tutor'

/** What the server sends when something went wrong, in its two shapes. */
export interface ErrorBody {
  message?: string
  errors?: Record<string, string[]>
}

const ENDPOINTS: Record<TutorTask, string> = {
  ask: '/api/v1/ai/tutor/ask',
  explain: '/api/v1/ai/tutor/explain',
  hint: '/api/v1/ai/tutor/hint',
}

export function csrfToken(): string {
  if (typeof document === 'undefined') return ''

  return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''
}

/** The headers every same-origin JSON call from the tutor lanes sends. */
export function jsonHeaders(withBody = true): Record<string, string> {
  return {
    ...(withBody ? { 'Content-Type': 'application/json' } : {}),
    Accept: 'application/json',
    'X-CSRF-TOKEN': csrfToken(),
    'X-Requested-With': 'XMLHttpRequest',
  }
}

export async function readErrorBody(response: Response): Promise<ErrorBody> {
  try {
    return (await response.json()) as ErrorBody
  } catch {
    return {}
  }
}

/** Unwraps a Laravel `{data: …}` envelope, tolerating a bare payload. */
export function unwrap<T>(payload: unknown): T {
  if (payload !== null && typeof payload === 'object' && 'data' in payload) {
    return (payload as { data: T }).data
  }

  return payload as T
}

const GENERAL_THREAD = '__general'

interface Thread {
  entries: TutorEntry[]
  conversationId: number | null
}

export function useTutor(subject: () => TutorSubject) {
  const { t } = useTutorI18n()
  const threads = ref<Record<string, Thread>>({})
  const isThinking = ref(false)
  const error = ref<string | null>(null)

  const threadKey = computed(() => subject().organSlug ?? GENERAL_THREAD)

  function thread(key: string = threadKey.value): Thread {
    const existing = threads.value[key]
    if (existing !== undefined) return existing

    const created: Thread = { entries: [], conversationId: null }
    threads.value = { ...threads.value, [key]: created }

    return threads.value[key] as Thread
  }

  /** Everything in the current organ's thread, dividers included. */
  const entries = computed<readonly TutorEntry[]>(
    () => threads.value[threadKey.value]?.entries ?? [],
  )

  /** Only the student and tutor turns — the pre-handover-18 shape. */
  const turns = computed<readonly TutorTurn[]>(() =>
    entries.value.filter((entry): entry is TutorTurn => entry.role !== 'divider'),
  )

  /** `shallowRef`-like view of the current thread's server id. */
  const conversationId = computed(() => threads.value[threadKey.value]?.conversationId ?? null)

  const lastAssistantTurn = computed(() =>
    [...turns.value].reverse().find((turn) => turn.role === 'assistant'),
  )

  /** Key of the newest assistant turn that arrived live (not restored). */
  const latestLiveKey = shallowRef<string | null>(null)

  let turnCounter = 0

  function nextKey(): string {
    turnCounter += 1
    return `turn-${turnCounter}`
  }

  function push(key: string, entry: TutorEntry): void {
    const target = thread(key)
    target.entries = [...target.entries, entry]
  }

  /** Clears the current organ's thread only. */
  function reset(): void {
    const target = thread()
    target.entries = []
    target.conversationId = null
    error.value = null
  }

  /**
   * Marks a change of focus inside the current thread. Consecutive changes
   * collapse into one divider, and an empty thread needs none.
   */
  function noteContextChange(label: string): void {
    const target = thread()
    if (target.entries.length === 0) return

    const last = target.entries[target.entries.length - 1]
    const divider: TutorEntry = { key: nextKey(), role: 'divider', label }

    target.entries =
      last?.role === 'divider'
        ? [...target.entries.slice(0, -1), divider]
        : [...target.entries, divider]
  }

  /**
   * Loads a saved conversation into the current organ's thread, so the next
   * question continues it on the server.
   */
  function restore(conversation: TutorConversation): void {
    const target = thread()
    target.conversationId = conversation.id
    target.entries = (conversation.messages ?? []).map((message) => ({
      key: nextKey(),
      role: message.role,
      content: message.content,
    }))
    latestLiveKey.value = null
    error.value = null
  }

  /**
   * `extra` carries Point-and-Ask context (handover 22): the tapped intent,
   * the lesson slug and the 3D view. Omitted fields are not sent, so older
   * callers send exactly what they always did.
   */
  async function send(
    task: TutorTask,
    question: string,
    extra: TutorAskContext = {},
  ): Promise<void> {
    if (isThinking.value) return

    const { organSlug, structureId } = subject()
    // Captured now: if the student switches organ mid-request, the reply
    // still lands in the thread it answers.
    const key = threadKey.value
    error.value = null

    // The student's turn is shown immediately. Waiting for the round trip to
    // echo it back makes the panel feel broken on a slow connection.
    if (question !== '') {
      push(key, { key: nextKey(), role: 'user', content: question })
    }

    isThinking.value = true

    try {
      const response = await fetch(ENDPOINTS[task], {
        method: 'POST',
        headers: jsonHeaders(),
        body: JSON.stringify({
          question: question === '' ? undefined : question,
          organSlug: organSlug ?? undefined,
          structureId: structureId ?? undefined,
          conversationId: thread(key).conversationId ?? undefined,
          intent: extra.intent ?? undefined,
          lesson_slug: extra.lessonSlug ?? undefined,
          view: extra.view ?? undefined,
        }),
      })

      if (!response.ok) {
        error.value = await messageFor(response)
        return
      }

      const payload = (await response.json()) as { data: TutorReply }
      const reply = payload.data
      const replyKey = nextKey()

      thread(key).conversationId = reply.conversationId
      push(key, {
        key: replyKey,
        role: 'assistant',
        content: reply.answer,
        sources: reply.sources,
        sourceNote: reply.sourceNote,
        followUps: reply.followUpQuestions,
        task,
        source: reply.source,
        actions: Array.isArray(reply.actions) ? reply.actions : [],
      })
      latestLiveKey.value = replyKey
    } catch {
      // Thrown only for a transport failure — fetch does not reject on a 4xx or
      // 5xx. So this really is "the network went away", not "the server said no".
      error.value = t('tutor.errors.network')
    } finally {
      isThinking.value = false
    }
  }

  /**
   * Turns a failed response into something a student can act on.
   *
   * Never surfaces a status code or a provider name. The 503 body already
   * carries an educational-tone message written by the exception handler
   * (bootstrap/app.php), so that one is passed through; the rest are mapped
   * here because Laravel's defaults ("Too Many Attempts.") are not written for
   * this audience.
   */
  async function messageFor(response: Response): Promise<string> {
    const body = await readErrorBody(response)

    if (response.status === 429) return t('tutor.errors.rate_limited')

    if (response.status === 422) {
      const first = Object.values(body.errors ?? {})[0]?.[0]
      return first ?? t('tutor.errors.invalid')
    }

    if (response.status === 401 || response.status === 419) {
      return t('tutor.errors.session_expired')
    }

    return body.message ?? t('tutor.errors.unavailable')
  }

  return {
    entries,
    turns,
    isThinking,
    error,
    conversationId,
    lastAssistantTurn,
    latestLiveKey,
    reset,
    restore,
    noteContextChange,
    ask: (question: string, extra?: TutorAskContext): Promise<void> => send('ask', question, extra),
    explain: (extra?: TutorAskContext): Promise<void> => send('explain', '', extra),
    hint: (question = ''): Promise<void> => send('hint', question),
  }
}
