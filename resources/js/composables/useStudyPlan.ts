/**
 * The Study Coach's plan for the signed-in student — handover 18 (C3).
 *
 *   POST /api/v1/ai/study-plan {} → {data: {summary, focusAreas, steps}}
 *
 * POST because the coach composes the plan (and may call a model) rather than
 * reading a stored row. Kept out of StudyPlanCard so no component queries
 * anything (invariant 8).
 */

import { ref, shallowRef } from 'vue'
import { jsonHeaders, readErrorBody, unwrap } from '@/composables/useTutor'
import { useTutorI18n } from '@/composables/useTutorI18n'
import type { StudyPlan } from '@/types/tutor'

export function useStudyPlan() {
  const { t } = useTutorI18n()
  const plan = shallowRef<StudyPlan | null>(null)
  const isLoading = ref(false)
  const error = ref<string | null>(null)

  let controller: AbortController | null = null

  async function load(): Promise<void> {
    controller?.abort()
    const current = new AbortController()
    controller = current

    isLoading.value = true
    error.value = null

    try {
      const response = await fetch('/api/v1/ai/study-plan', {
        method: 'POST',
        headers: jsonHeaders(),
        body: '{}',
        signal: current.signal,
      })

      if (!response.ok) {
        const body = await readErrorBody(response)
        error.value =
          response.status === 404 || response.status === 405
            ? t('coach.errors.not_available')
            : response.status === 429
              ? t('coach.errors.rate_limited')
              : response.status === 401 || response.status === 419
                ? t('coach.errors.session_expired')
                : (body.message ?? t('coach.errors.failed'))
        return
      }

      const data = unwrap<StudyPlan>(await response.json())
      plan.value = {
        summary: data.summary ?? '',
        focusAreas: data.focusAreas ?? [],
        steps: data.steps ?? [],
      }
    } catch (caught) {
      if (caught instanceof DOMException && caught.name === 'AbortError') return
      error.value = t('coach.errors.network')
    } finally {
      if (controller === current) {
        isLoading.value = false
        controller = null
      }
    }
  }

  function cancel(): void {
    controller?.abort()
    controller = null
    isLoading.value = false
  }

  return { plan, isLoading, error, load, cancel }
}
