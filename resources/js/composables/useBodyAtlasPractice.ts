/**
 * "Practice quiz" from the Body Atlas: start an organ practice session and go
 * to it (contract C2, `POST /api/v1/assessments`).
 *
 * The HTTP lives here so no component queries anything (invariant 8). The
 * session payload is never inspected beyond its id — correctness is the exam
 * page's business, and this file never sees a key (invariant 4).
 *
 * The assessment backend ships in a sibling lane. Until its route exists the
 * endpoint 404s; `available` then turns false and the card hides the button
 * for the rest of the visit rather than offering a control that cannot work.
 *
 * `error` is an i18n key (`atlas.practice.*`), never copy: the card calls t().
 */

import { ref } from 'vue'
import { router } from '@inertiajs/vue3'

/** Ten questions: long enough to be worth starting, inside every organ's pool of 15. */
export const ATLAS_PRACTICE_QUESTION_COUNT = 10

export interface AtlasPracticeOptions {
  /** Injected for tests. */
  readonly fetcher?: typeof fetch
  /** Injected for tests; defaults to an Inertia visit. */
  readonly visit?: (url: string) => void
}

export function useBodyAtlasPractice(options: AtlasPracticeOptions = {}) {
  const fetcher = options.fetcher ?? ((input, init) => fetch(input, init))
  const visit = options.visit ?? ((url: string) => router.visit(url))

  const available = ref(true)
  const starting = ref<string | null>(null)
  const error = ref<string | null>(null)

  async function start(organSlug: string): Promise<void> {
    if (!available.value || starting.value !== null) return
    starting.value = organSlug
    error.value = null

    try {
      const response = await fetcher('/api/v1/assessments', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify({
          scope_type: 'organ',
          scope_slug: organSlug,
          mode: 'practice',
          question_count: ATLAS_PRACTICE_QUESTION_COUNT,
          timed: false,
          proctored: false,
        }),
      })

      if (response.status === 404) {
        available.value = false
        return
      }

      if (!response.ok) {
        error.value =
          response.status === 422 ? 'atlas.practice.not_enough' : 'atlas.practice.failed'
        return
      }

      const body = (await response.json()) as { data?: { id?: unknown } }
      const id = body.data?.id
      if (typeof id !== 'string' && typeof id !== 'number') {
        error.value = 'atlas.practice.failed'
        return
      }

      visit(`/exams/${encodeURIComponent(String(id))}`)
    } catch {
      error.value = 'atlas.practice.offline'
    } finally {
      starting.value = null
    }
  }

  return { available, starting, error, start }
}

function csrfToken(): string {
  return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''
}
