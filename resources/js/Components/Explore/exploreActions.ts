/**
 * The two server actions on the Explore information panel — handover 18.
 *
 * Framework-free and fetcher-injectable, so the page stays a view and these
 * stay testable without a component. Both endpoints belong to other lanes
 * (C2 assessment sessions, C4 flashcards); a 404 from either means "not in
 * this build", and the page hides the button rather than keep offering it.
 *
 * Nothing here sees an answer key: a session comes back as its public id and
 * the page navigates to it (invariant 4).
 */

import { notifyFlashcardsChanged } from '@/lib/flashcardsChanged'
import { translate, type TranslateParams } from '@/i18n'
import explore from '../../../../lang/en/ui/explore.json'

export type Fetcher = typeof fetch

export type ActionFailure = {
  readonly ok: false
  /** The HTTP status, or null for a network error. */
  readonly status: number | null
  readonly message: string
}

export type ActionResult<T> = { readonly ok: true; readonly value: T } | ActionFailure

/** Ten untimed practice questions — the "Quiz me" contract in handover 18. */
export const PRACTICE_QUESTION_COUNT = 10

/** Organ-wide "Flashcards" adds at most this many structures in one go. */
export const FLASHCARD_BATCH_LIMIT = 12

/**
 * The English fallback a failed start carries when the server said nothing
 * useful. A page compares against these to show its own translated line
 * instead; a message the server wrote is passed through as it came.
 */
export const QUIZ_FAILED_MESSAGE = explore.actions.quiz_failed
export const QUIZ_FAILED_NETWORK_MESSAGE = explore.actions.quiz_failed_network

/** A translator: `useI18n().t`, or the English catalog when none is given. */
export type Translate = (key: string, params?: TranslateParams) => string

const ENGLISH_ACTIONS: Record<string, string> = Object.fromEntries(
  Object.entries(explore.actions).map(([key, value]) => [`explore.actions.${key}`, value]),
)

const english: Translate = (key, params) => translate(ENGLISH_ACTIONS, 'en', key, params)

function csrfToken(): string {
  if (typeof document === 'undefined') return ''
  return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''
}

function postJson(fetcher: Fetcher, url: string, body: unknown): Promise<Response> {
  return fetcher(url, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': csrfToken(),
    },
    credentials: 'same-origin',
    body: JSON.stringify(body),
  })
}

async function failureFrom(response: Response, fallback: string): Promise<ActionFailure> {
  let message = fallback

  try {
    const body = (await response.json()) as { message?: unknown }
    if (typeof body.message === 'string' && body.message.trim() !== '') message = body.message
  } catch {
    // Not JSON; the fallback says enough.
  }

  return { ok: false, status: response.status, message }
}

/**
 * POST /api/v1/assessments for a practice session on one organ. Resolves to
 * the session's public id, which the page opens at `/exams/{id}`.
 */
export async function startOrganPractice(
  organSlug: string,
  fetcher: Fetcher = fetch,
): Promise<ActionResult<{ id: string }>> {
  let response: Response

  try {
    response = await postJson(fetcher, '/api/v1/assessments', {
      scope_type: 'organ',
      scope_slug: organSlug,
      mode: 'practice',
      question_count: PRACTICE_QUESTION_COUNT,
      timed: false,
      proctored: false,
    })
  } catch {
    return {
      ok: false,
      status: null,
      message: QUIZ_FAILED_NETWORK_MESSAGE,
    }
  }

  if (!response.ok) return failureFrom(response, QUIZ_FAILED_MESSAGE)

  try {
    const body = (await response.json()) as { data?: { id?: unknown } }
    const id = body.data?.id

    if (typeof id === 'string' || typeof id === 'number')
      return { ok: true, value: { id: String(id) } }
  } catch {
    // Fall through to the malformed-response failure.
  }

  return { ok: false, status: response.status, message: QUIZ_FAILED_MESSAGE }
}

export interface FlashcardOutcome {
  /** Newly added to the deck. */
  readonly added: number
  /** Already in the deck (the endpoint answered with a conflict or validation error). */
  readonly existing: number
  /** Network or server errors. */
  readonly failed: number
  /** The endpoint does not exist in this build (404). */
  readonly unavailable: boolean
}

/**
 * POST /api/v1/flashcards once per structure. Settles every request rather
 * than stopping at the first failure, so one bad id does not cost the rest.
 */
export async function addFlashcards(
  structureIds: readonly string[],
  fetcher: Fetcher = fetch,
): Promise<FlashcardOutcome> {
  const ids = structureIds.slice(0, FLASHCARD_BATCH_LIMIT)

  const results = await Promise.allSettled(
    ids.map((id) => {
      // Structure ids are opaque strings on this side of the contract and
      // integers on the server's; convert at the boundary.
      const numeric = Number(id)
      return postJson(fetcher, '/api/v1/flashcards', {
        structure_id: Number.isFinite(numeric) ? numeric : id,
      })
    }),
  )

  let added = 0
  let existing = 0
  let failed = 0
  let unavailable = false

  for (const result of results) {
    if (result.status === 'rejected') {
      failed += 1
      continue
    }

    const status = result.value.status

    // C4 answers 201 for a new card and 200 `{created:false}` for one already
    // in the deck; only the former is "added".
    if (result.value.ok) {
      if (await alreadyInDeck(result.value)) existing += 1
      else added += 1
    } else if (status === 404) unavailable = true
    else if (status === 409 || status === 422) existing += 1
    else failed += 1
  }

  if (added > 0) notifyFlashcardsChanged()

  return { added, existing, failed, unavailable }
}

async function alreadyInDeck(response: Response): Promise<boolean> {
  if (response.status !== 200) return false

  try {
    const body = (await response.json()) as { created?: unknown }
    return body.created === false
  } catch {
    return false
  }
}

/**
 * The toast line for a flashcard outcome, in the reader's language when the
 * page passes its `t`.
 */
export function describeFlashcards(
  outcome: FlashcardOutcome,
  subject: string | null,
  t: Translate = english,
): string {
  if (outcome.unavailable) return t('explore.actions.flashcards_unavailable')

  if (outcome.added === 0 && outcome.existing > 0 && outcome.failed === 0) {
    return subject === null
      ? t('explore.actions.flashcards_already_all')
      : t('explore.actions.flashcards_already_one', { subject })
  }

  if (outcome.added === 0) return t('explore.actions.flashcards_failed')

  const named = subject !== null && outcome.added === 1

  if (outcome.failed > 0) {
    return named
      ? t('explore.actions.flashcards_added_named_partial', { subject, failed: outcome.failed })
      : t('explore.actions.flashcards_added_partial', {
          count: outcome.added,
          failed: outcome.failed,
        })
  }

  return named
    ? t('explore.actions.flashcards_added_named', { subject })
    : t('explore.actions.flashcards_added', { count: outcome.added })
}
