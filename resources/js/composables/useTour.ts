/**
 * The HTTP client for guided tours (handover 31).
 *
 * The only place a tour page touches the network (invariant 8): the page and
 * its components display what this returns. Follows `useShowMe`'s
 * convention — `fetch`, same-origin credentials, the CSRF token, a `{data}`
 * envelope back — and never throws: a failed call resolves to a result the
 * caller can show.
 */

import { csrfToken } from '@/composables/useExamApi'
import type { ExamSession } from '@/types/exams'
import type { TourDto, TourProgressDto, TourProgressEvent, TourSummary } from '@/types/tours'

const BASE = '/api/v1/tours'

export type TourAssessmentResult =
  | { readonly ok: true; readonly session: ExamSession }
  | { readonly ok: true; readonly session: null }
  | { readonly ok: false }

export type TourCompleteResult =
  | { readonly ok: true; readonly progress: TourProgressDto }
  | { readonly ok: false; readonly error: 'not_finished' | 'failed' }

async function send(
  method: 'GET' | 'POST' | 'PUT',
  url: string,
  body?: unknown,
  fetcher: typeof fetch = fetch,
): Promise<Response> {
  return fetcher(url, {
    method,
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': csrfToken(),
      ...(body === undefined ? {} : { 'Content-Type': 'application/json' }),
    },
    ...(body === undefined ? {} : { body: JSON.stringify(body) }),
  })
}

async function data<T>(response: Response): Promise<T | null> {
  try {
    const payload = (await response.json()) as { data?: T }
    return payload?.data ?? null
  } catch {
    return null
  }
}

function path(slug: string, rest = ''): string {
  return `${BASE}/${encodeURIComponent(slug)}${rest}`
}

export function useTour(fetcher: typeof fetch = (...args) => fetch(...args)) {
  /** Published tours, optionally on one organ; empty on any failure. */
  async function list(organSlug?: string | null): Promise<TourSummary[]> {
    const url = organSlug ? `${BASE}?${new URLSearchParams({ organ: organSlug })}` : BASE
    try {
      const response = await send('GET', url, undefined, fetcher)
      if (!response.ok) return []
      const tours = await data<TourSummary[]>(response)
      return Array.isArray(tours) ? tours : []
    } catch {
      return []
    }
  }

  /** One tour for the signed-in student, or null. */
  async function show(slug: string): Promise<TourDto | null> {
    try {
      const response = await send('GET', path(slug), undefined, fetcher)
      return response.ok ? await data<TourDto>(response) : null
    } catch {
      return null
    }
  }

  /** Records start / reached / completed; the new progress, or null on failure. */
  async function progress(
    slug: string,
    change: TourProgressEvent,
  ): Promise<TourProgressDto | null> {
    const body =
      change.event === 'start'
        ? { event: 'start' }
        : { event: change.event, stop_key: change.stopKey }
    try {
      const response = await send('PUT', path(slug, '/progress'), body, fetcher)
      return response.ok ? await data<TourProgressDto>(response) : null
    } catch {
      return null
    }
  }

  /** The closing practice session: a session, null (204: nothing to ask), or a failure. */
  async function assessment(slug: string): Promise<TourAssessmentResult> {
    try {
      const response = await send('POST', path(slug, '/assessment'), {}, fetcher)
      if (response.status === 204) return { ok: true, session: null }
      if (!response.ok) return { ok: false }
      const session = await data<ExamSession>(response)
      return session === null ? { ok: false } : { ok: true, session }
    } catch {
      return { ok: false }
    }
  }

  /** Finishes the tour; the server decides whether it is finished. */
  async function complete(slug: string): Promise<TourCompleteResult> {
    try {
      const response = await send('POST', path(slug, '/complete'), {}, fetcher)
      if (response.status === 409) return { ok: false, error: 'not_finished' }
      if (!response.ok) return { ok: false, error: 'failed' }
      const result = await data<TourProgressDto>(response)
      return result === null ? { ok: false, error: 'failed' } : { ok: true, progress: result }
    } catch {
      return { ok: false, error: 'failed' }
    }
  }

  return { list, show, progress, assessment, complete }
}

export type TourApi = ReturnType<typeof useTour>

/** Whole minutes for an estimate, never less than one. */
export function estimateMinutes(seconds: number): number {
  return Math.max(1, Math.ceil(seconds / 60))
}
