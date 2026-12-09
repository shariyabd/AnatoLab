import { computed, type ComputedRef } from 'vue'
import { usePage } from '@inertiajs/vue3'

/**
 * The learner's mode and narrator — handover 24.
 *
 * Read-only and computed from the `learningMode` shared prop
 * (HandleInertiaRequests), so a settings change that reloads props updates
 * every consumer without a full page reload. Presentation only: nothing here
 * may change what is correct or how it is graded.
 */
export type LearningMode = 'explorer' | 'student' | 'advanced'

export type NarratorPersona = 'none' | 'heart_buddy' | 'lab_guide' | 'professor'

export const LEARNING_MODES: readonly LearningMode[] = ['explorer', 'student', 'advanced']

export const NARRATOR_PERSONAS: readonly NarratorPersona[] = [
  'none',
  'heart_buddy',
  'lab_guide',
  'professor',
]

export interface UseLearningMode {
  mode: ComputedRef<LearningMode>
  isExplorer: ComputedRef<boolean>
  isAdvanced: ComputedRef<boolean>
  narrator: ComputedRef<NarratorPersona>
}

function asMode(value: unknown): LearningMode {
  return LEARNING_MODES.includes(value as LearningMode) ? (value as LearningMode) : 'student'
}

function asNarrator(value: unknown): NarratorPersona {
  return NARRATOR_PERSONAS.includes(value as NarratorPersona) ? (value as NarratorPersona) : 'none'
}

export function useLearningMode(): UseLearningMode {
  const page = usePage()

  // Optional chaining: an error page rendered before the session started
  // carries no shared props at all.
  const mode = computed(() => asMode(page.props.learningMode?.mode))
  const narrator = computed(() => asNarrator(page.props.learningMode?.narrator))

  return {
    mode,
    isExplorer: computed(() => mode.value === 'explorer'),
    isAdvanced: computed(() => mode.value === 'advanced'),
    narrator,
  }
}
