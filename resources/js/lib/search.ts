/**
 * The command palette's client — handover 18 (C7).
 *
 * Mirrors App\Http\Resources\Search\SearchResultResource. Framework-free so
 * the palette component stays a view and this stays testable.
 */

export type SearchResultType = 'organ' | 'structure' | 'lesson' | 'quiz'

export interface SearchResultDto {
  type: SearchResultType
  title: string
  subtitle: string | null
  /** A same-origin path, ready for router.visit. */
  href: string
}

/** Matches SearchService::MIN_LENGTH — shorter queries are not sent. */
export const MIN_QUERY_LENGTH = 2

export const RESULT_GROUP_LABELS: Readonly<Record<SearchResultType, string>> = {
  organ: 'Organs',
  structure: 'Structures',
  lesson: 'Lessons',
  quiz: 'Quizzes',
}

export const RESULT_ICONS: Readonly<Record<SearchResultType, string>> = {
  organ: 'cube',
  structure: 'crosshair',
  lesson: 'book-open',
  quiz: 'target',
}

function isResult(value: unknown): value is SearchResultDto {
  if (typeof value !== 'object' || value === null) return false

  const row = value as Record<string, unknown>

  return (
    typeof row.title === 'string' &&
    typeof row.href === 'string' &&
    typeof row.type === 'string' &&
    row.type in RESULT_GROUP_LABELS
  )
}

/**
 * GET /api/v1/search?q=. Resolves to [] for a short query without a request.
 * Rejects on HTTP failure; an AbortError propagates so a superseded keystroke
 * can be ignored by the caller.
 */
export async function searchCatalogue(
  query: string,
  signal?: AbortSignal,
  fetcher: typeof fetch = fetch,
): Promise<SearchResultDto[]> {
  const term = query.trim()

  if (term.length < MIN_QUERY_LENGTH) return []

  const response = await fetcher(`/api/v1/search?q=${encodeURIComponent(term)}`, {
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    credentials: 'same-origin',
    signal,
  })

  if (!response.ok) throw new Error(`HTTP ${String(response.status)}`)

  const body = (await response.json()) as { data?: unknown }

  return Array.isArray(body.data) ? body.data.filter(isResult) : []
}
