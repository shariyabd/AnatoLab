/**
 * The flashcard endpoints (contract C4), as typed functions.
 *
 * Lives beside the components that use it rather than in a composable file of
 * its own; the review page and the dashboard's weak-spot "Review" action both
 * call through here so there is one place that knows the URLs.
 */
import type {
  DueFlashcardDto,
  FlashcardCardDto,
  FlashcardGrade,
  FlashcardReviewDto,
  FlashcardStatsDto,
} from '@/types/flashcards'
import { notifyFlashcardsChanged } from '@/lib/flashcardsChanged'

/**
 * A failed flashcard call. `message` is the server's own (already in the
 * request's locale) when it sent one; otherwise `messageKey` names the i18n
 * string to show, because this module cannot translate — it runs outside any
 * component. Show it through `errorText()`.
 */
export class FlashcardApiError extends Error {
  constructor(
    message: string,
    readonly status: number,
    readonly messageKey: string | null = null,
  ) {
    super(message)
    this.name = 'FlashcardApiError'
  }
}

/**
 * The words for a caught error: the catalog string it names, the server's
 * message, or `fallbackKey` for anything else.
 */
export function errorText(
  caught: unknown,
  t: (key: string) => string,
  fallbackKey: string,
): string {
  if (caught instanceof FlashcardApiError) {
    if (caught.messageKey !== null) return t(caught.messageKey)
    if (caught.message !== '') return caught.message
  }

  return t(fallbackKey)
}

function csrfToken(): string {
  return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''
}

async function request<T>(url: string, init: RequestInit = {}): Promise<T> {
  let response: Response

  try {
    response = await fetch(url, {
      ...init,
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
        ...(init.headers ?? {}),
      },
    })
  } catch {
    throw new FlashcardApiError('', 0, 'review.errors.network')
  }

  if (!response.ok) {
    let message = ''

    try {
      const body = (await response.json()) as { message?: unknown }
      if (typeof body.message === 'string' && body.message !== '') message = body.message
    } catch {
      // Not JSON — keep the generic message.
    }

    if (response.status === 429) {
      throw new FlashcardApiError('', 429, 'review.errors.throttled')
    }

    throw new FlashcardApiError(
      message,
      response.status,
      message === '' ? 'review.errors.generic' : null,
    )
  }

  return (await response.json()) as T
}

export async function fetchDueCards(limit = 20): Promise<DueFlashcardDto[]> {
  const body = await request<{ data: DueFlashcardDto[] }>(`/api/v1/flashcards/due?limit=${limit}`)
  return body.data
}

export async function fetchStats(): Promise<FlashcardStatsDto> {
  const body = await request<{ data: FlashcardStatsDto }>('/api/v1/flashcards/stats')
  return body.data
}

export async function addCard(
  structureId: string,
): Promise<{ card: FlashcardCardDto; created: boolean }> {
  const body = await request<{ data: FlashcardCardDto; created: boolean }>('/api/v1/flashcards', {
    method: 'POST',
    body: JSON.stringify({ structure_id: Number(structureId) }),
  })
  notifyFlashcardsChanged()
  return { card: body.data, created: body.created }
}

export async function addWeakAreas(): Promise<{ added: number; stats: FlashcardStatsDto }> {
  const body = await request<{ data: { added: number; stats: FlashcardStatsDto } }>(
    '/api/v1/flashcards/from-weak-areas',
    { method: 'POST', body: '{}' },
  )
  notifyFlashcardsChanged()
  return body.data
}

export async function reviewCard(
  cardId: string,
  grade: FlashcardGrade,
): Promise<FlashcardReviewDto> {
  const body = await request<{ data: FlashcardReviewDto }>(
    `/api/v1/flashcards/${encodeURIComponent(cardId)}/review`,
    { method: 'POST', body: JSON.stringify({ grade }) },
  )
  notifyFlashcardsChanged()
  return body.data
}
