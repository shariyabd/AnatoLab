/**
 * The result page's two follow-up requests — handover 18, contracts C2–C4.
 *
 * Both endpoints belong to other lanes and may not exist yet in a given build:
 * the Examiner debrief (C3) and flashcards (C4). So each one fails *closed*:
 * the debrief card disappears on any error, and the "Add to flashcards"
 * actions disappear the first time the endpoint answers 404 or 405. Nothing
 * here ever shows a broken button.
 */

import { reactive, ref, shallowRef } from 'vue'
import { examApi, ExamApiError, type ExamApi } from '@/composables/useExamApi'
import type { ExamDebrief } from '@/types/exams'

export type DebriefState = 'idle' | 'loading' | 'ready' | 'hidden'
export type FlashcardState = 'idle' | 'saving' | 'added' | 'error'

export function useExamResult(sessionId: string, options: { api?: ExamApi } = {}) {
  const api = options.api ?? examApi

  const debrief = shallowRef<ExamDebrief | null>(null)
  const debriefState = ref<DebriefState>('idle')

  const flashcardsAvailable = ref(true)
  const flashcards = reactive<Record<string, FlashcardState>>({})

  async function loadDebrief(): Promise<void> {
    if (debriefState.value === 'loading' || debriefState.value === 'ready') return

    debriefState.value = 'loading'

    try {
      const data = await api.debrief(sessionId)

      if (data === undefined || data === null || typeof data.summary !== 'string') {
        debriefState.value = 'hidden'

        return
      }

      debrief.value = data
      debriefState.value = 'ready'
    } catch {
      debriefState.value = 'hidden'
    }
  }

  async function addToFlashcards(structureId: string): Promise<void> {
    const state = flashcards[structureId]
    if (!flashcardsAvailable.value || state === 'saving' || state === 'added') return

    flashcards[structureId] = 'saving'

    try {
      await api.addFlashcard(structureId)
      flashcards[structureId] = 'added'
    } catch (caught) {
      if (caught instanceof ExamApiError && (caught.status === 404 || caught.status === 405)) {
        flashcardsAvailable.value = false
        delete flashcards[structureId]

        return
      }

      // 409 from the unique (user, structure) card means it is already there.
      if (caught instanceof ExamApiError && caught.status === 409) {
        flashcards[structureId] = 'added'

        return
      }

      flashcards[structureId] = 'error'
    }
  }

  return { debrief, debriefState, loadDebrief, flashcardsAvailable, flashcards, addToFlashcards }
}
