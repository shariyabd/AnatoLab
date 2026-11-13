/**
 * The HTTP client for assessment sessions — handover 18, contract C2.
 *
 * Every request the exam pages make goes through here, so no component or
 * page fetches anything itself (invariant 8). The convention is the one
 * `useQuiz` uses: `fetch`, same-origin credentials, the CSRF token read from
 * `<meta name="csrf-token">` (app.ts keeps it in step), JSON both ways.
 *
 * Request bodies are snake_case because that is what the FormRequests read;
 * responses are camelCase inside a `{data}` envelope, which `request()` strips.
 */

import type {
  AnswerPayload,
  AnswerResponse,
  CreateAssessmentPayload,
  ExamDebrief,
  ExamResult,
  ExamSession,
  IntegrityEventType,
} from '@/types/exams'
import { notifyFlashcardsChanged } from '@/lib/flashcardsChanged'

/**
 * A failed request, with the status kept so callers can branch on 404 / 422.
 *
 * Handover 19: when the client wrote the message itself (no server text to
 * show), `message` is an `exams.errors.*` catalog key; a message the server
 * sent (a validation error) is already in the request's locale and is kept
 * verbatim. `examErrorText()` turns either into display text.
 */
export class ExamApiError extends Error {
  constructor(
    message: string,
    readonly status: number,
  ) {
    super(message)
    this.name = 'ExamApiError'
  }
}

export const EXAM_ERROR_PREFIX = 'exams.errors.'

/** Display text for an error ref: catalog keys are translated, server text passes through. */
export function examErrorText(
  message: string | null | undefined,
  t: (key: string) => string,
): string | null {
  if (message === null || message === undefined || message === '') return null

  return message.startsWith(EXAM_ERROR_PREFIX) ? t(message) : message
}

export function csrfToken(): string {
  if (typeof document === 'undefined') return ''

  return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''
}

/** Numeric strings travel as numbers, matching the integer ids the server validates. */
export function wireId(id: string | number): string | number {
  return typeof id === 'string' && /^\d+$/.test(id) ? Number(id) : id
}

async function request<T>(
  method: 'GET' | 'POST',
  url: string,
  body?: unknown,
  fetcher: typeof fetch = fetch,
): Promise<T> {
  let response: Response

  try {
    response = await fetcher(url, {
      method,
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(method === 'POST'
          ? { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() }
          : {}),
      },
      body: body === undefined ? undefined : JSON.stringify(body),
    })
  } catch {
    throw new ExamApiError(`${EXAM_ERROR_PREFIX}network`, 0)
  }

  if (!response.ok) {
    throw new ExamApiError(await messageFor(response), response.status)
  }

  if (response.status === 204) return undefined as T

  const text = await response.text()
  if (text === '') return undefined as T

  const payload = JSON.parse(text) as { data?: T } | T

  if (typeof payload === 'object' && payload !== null && 'data' in payload) {
    return (payload as { data: T }).data
  }

  return payload as T
}

async function messageFor(response: Response): Promise<string> {
  if (response.status === 401 || response.status === 419) {
    return `${EXAM_ERROR_PREFIX}session_expired`
  }

  if (response.status === 429) {
    return `${EXAM_ERROR_PREFIX}throttled`
  }

  try {
    const body = (await response.json()) as {
      message?: string
      errors?: Record<string, string[]>
    }

    return Object.values(body.errors ?? {})[0]?.[0] ?? body.message ?? fallback(response.status)
  } catch {
    return fallback(response.status)
  }
}

function fallback(status: number): string {
  if (status === 403) return `${EXAM_ERROR_PREFIX}forbidden`
  if (status === 404) return `${EXAM_ERROR_PREFIX}not_found`

  return `${EXAM_ERROR_PREFIX}server`
}

export interface ExamApi {
  create(payload: CreateAssessmentPayload): Promise<ExamSession>
  /** Start a proctored exam's clock once the student has passed the consent check. */
  begin(sessionId: string): Promise<ExamSession>
  answer(sessionId: string, payload: AnswerPayload): Promise<AnswerResponse>
  submit(sessionId: string): Promise<ExamResult>
  integrity(
    sessionId: string,
    type: IntegrityEventType,
    detail?: Record<string, unknown>,
  ): Promise<void>
  debrief(sessionId: string): Promise<ExamDebrief>
  addFlashcard(structureId: string): Promise<void>
}

/** Build the client. `fetcher` is injectable so tests assert payloads without a network. */
export function createExamApi(fetcher: typeof fetch = (...args) => fetch(...args)): ExamApi {
  const base = '/api/v1/assessments'

  return {
    create: (payload) => request<ExamSession>('POST', base, payload, fetcher),
    begin: (sessionId) => request<ExamSession>('POST', `${base}/${sessionId}/begin`, {}, fetcher),
    answer: (sessionId, payload) =>
      request<AnswerResponse>('POST', `${base}/${sessionId}/answers`, payload, fetcher),
    submit: (sessionId) => request<ExamResult>('POST', `${base}/${sessionId}/submit`, {}, fetcher),
    integrity: (sessionId, type, detail) =>
      request<void>(
        'POST',
        `${base}/${sessionId}/integrity`,
        detail === undefined ? { type } : { type, detail },
        fetcher,
      ),
    debrief: (sessionId) =>
      request<ExamDebrief>('POST', `${base}/${sessionId}/debrief`, {}, fetcher),
    addFlashcard: (structureId) =>
      request<void>(
        'POST',
        '/api/v1/flashcards',
        { structure_id: wireId(structureId) },
        fetcher,
      ).then(() => notifyFlashcardsChanged()),
  }
}

/** The shared client the pages use. */
export const examApi: ExamApi = createExamApi()

/** Composable-style accessor, for symmetry with the other exam composables. */
export function useExamApi(): ExamApi {
  return examApi
}
