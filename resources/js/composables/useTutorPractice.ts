/**
 * "Quiz me" — asks the Quizmaster agent for a practice session (handover 18, C3).
 *
 *   POST /api/v1/ai/practice {organ_slug, structure_id?}
 *     → {data: {sessionId, generated, source}}
 *
 * The endpoint lands through a later glue lane. Until it does the server
 * answers 404 or 405; that is remembered for the rest of the visit in one
 * module-level flag, so every panel on the page hides the chip together
 * instead of offering a button that can only fail.
 */

import { readonly, ref } from 'vue'
import { useTutorI18n } from '@/composables/useTutorI18n'
import { jsonHeaders, readErrorBody, unwrap } from '@/composables/useTutor'
import type { PracticeSessionResponse } from '@/types/tutor'

const available = ref(true)

export interface PracticeRequest {
  organSlug: string
  structureId?: number | null
  count?: number
}

export type PracticeOutcome =
  { ok: true; session: PracticeSessionResponse } | { ok: false; message: string }

/** Test seam: the flag is module state. */
export function resetPracticeAvailability(): void {
  available.value = true
}

export function useTutorPractice() {
  const { t } = useTutorI18n()
  const isStarting = ref(false)

  async function startPractice(request: PracticeRequest): Promise<PracticeOutcome> {
    isStarting.value = true

    try {
      const response = await fetch('/api/v1/ai/practice', {
        method: 'POST',
        headers: jsonHeaders(),
        body: JSON.stringify({
          organ_slug: request.organSlug,
          structure_id: request.structureId ?? undefined,
          count: request.count ?? undefined,
        }),
      })

      if (response.status === 404 || response.status === 405) {
        available.value = false
        return { ok: false, message: t('tutor.practice.not_enabled') }
      }

      if (!response.ok) {
        const body = await readErrorBody(response)
        if (response.status === 429) {
          return { ok: false, message: t('tutor.practice.too_many') }
        }
        if (response.status === 422) {
          const first = Object.values(body.errors ?? {})[0]?.[0]
          return { ok: false, message: first ?? t('tutor.practice.cannot_build') }
        }
        return { ok: false, message: body.message ?? t('tutor.practice.not_prepared') }
      }

      const session = unwrap<PracticeSessionResponse>(await response.json())

      return { ok: true, session }
    } catch {
      return { ok: false, message: t('tutor.practice.network') }
    } finally {
      isStarting.value = false
    }
  }

  return { isStarting, practiceAvailable: readonly(available), startPractice }
}
