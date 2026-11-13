/**
 * The exam builder's state and its one request — handover 18, contract C2.
 *
 * The page binds controls to these refs; `payload` is the exact body of
 * POST /api/v1/assessments, so the rules that shape it (exam mode is timed,
 * only exam mode can be proctored, "any" difficulty is omitted) live in one
 * testable place rather than in a template.
 */

import { computed, ref } from 'vue'
import { examApi, type ExamApi } from '@/composables/useExamApi'
import type { CreateAssessmentPayload, ExamMode, ExamScopes, ExamSession } from '@/types/exams'

export type BuilderScope = 'organ' | 'system' | 'mixed'
export type BuilderDifficulty = 'any' | '1' | '2' | '3'

export const QUESTION_COUNTS = [10, 20, 30] as const
export const SECONDS_PER_QUESTION = 60

/**
 * A preselection from the URL — `/exams?scope=organ&slug=heart&mode=exam`,
 * which the quiz cards' "Take as exam" opens. Anything that does not name a
 * real scope is ignored and the builder keeps its defaults.
 */
export interface BuilderInitial {
  readonly scope?: string | null
  readonly slug?: string | null
  readonly mode?: string | null
}

export function builderInitialFromUrl(search: string): BuilderInitial {
  const params = new URLSearchParams(search)

  return { scope: params.get('scope'), slug: params.get('slug'), mode: params.get('mode') }
}

export function useExamBuilder(
  scopes: ExamScopes,
  options: { api?: ExamApi; initial?: BuilderInitial } = {},
) {
  const api = options.api ?? examApi
  const initial = options.initial ?? {}

  const firstOrgan = scopes.organs.find((organ) => organ.questionCount > 0) ?? scopes.organs[0]
  const firstSystem = scopes.systems.find((system) => system.questionCount > 0) ?? scopes.systems[0]

  const wantedOrgan =
    initial.scope === 'organ'
      ? scopes.organs.find((organ) => organ.slug === initial.slug)
      : undefined
  const wantedSystem =
    initial.scope === 'system'
      ? scopes.systems.find((system) => system.slug === initial.slug)
      : undefined

  const scope = ref<BuilderScope>(
    wantedOrgan !== undefined
      ? 'organ'
      : wantedSystem !== undefined
        ? 'system'
        : initial.scope === 'mixed'
          ? 'mixed'
          : firstOrgan !== undefined
            ? 'organ'
            : 'mixed',
  )
  const organSlug = ref<string | null>(wantedOrgan?.slug ?? firstOrgan?.slug ?? null)
  const systemSlug = ref<string | null>(wantedSystem?.slug ?? firstSystem?.slug ?? null)
  const mode = ref<ExamMode>(initial.mode === 'exam' ? 'exam' : 'practice')
  const count = ref<number>(10)
  const difficulty = ref<BuilderDifficulty>('any')
  const proctored = ref(false)

  const starting = ref(false)
  const error = ref<string | null>(null)

  const totalQuestions = computed(() =>
    scopes.organs.reduce((sum, organ) => sum + organ.questionCount, 0),
  )

  const selectedOrgan = computed(
    () => scopes.organs.find((organ) => organ.slug === organSlug.value) ?? null,
  )
  const selectedSystem = computed(
    () => scopes.systems.find((system) => system.slug === systemSlug.value) ?? null,
  )

  /** Questions the chosen scope can draw from (before difficulty filtering). */
  const available = computed(() => {
    if (scope.value === 'organ') return selectedOrgan.value?.questionCount ?? 0
    if (scope.value === 'system') return selectedSystem.value?.questionCount ?? 0

    return totalQuestions.value
  })

  /**
   * The chosen scope's name, or an `exams.index.*` catalog key when there is
   * no name to show (nothing picked, or the adaptive mix) — the page
   * translates keys; organ and system names arrive localised from the server.
   */
  const scopeLabel = computed(() => {
    if (scope.value === 'organ') return selectedOrgan.value?.name ?? 'exams.index.choose_organ'
    if (scope.value === 'system') return selectedSystem.value?.name ?? 'exams.index.choose_system'

    return 'exams.index.scope.mixed'
  })

  const effectiveCount = computed(() => Math.min(count.value, Math.max(available.value, 0)))
  const timeLimitMinutes = computed(() =>
    mode.value === 'exam' ? Math.ceil((effectiveCount.value * SECONDS_PER_QUESTION) / 60) : null,
  )

  const canStart = computed(() => {
    if (starting.value || available.value === 0) return false
    if (scope.value === 'organ') return organSlug.value !== null
    if (scope.value === 'system') return systemSlug.value !== null

    return true
  })

  const payload = computed<CreateAssessmentPayload>(() => {
    const body: CreateAssessmentPayload = {
      scope_type: scope.value,
      scope_slug:
        scope.value === 'organ'
          ? organSlug.value
          : scope.value === 'system'
            ? systemSlug.value
            : null,
      mode: mode.value,
      question_count: count.value,
      timed: mode.value === 'exam',
      proctored: mode.value === 'exam' && proctored.value,
    }

    return difficulty.value === 'any' ? body : { ...body, difficulty: Number(difficulty.value) }
  })

  async function start(): Promise<ExamSession | null> {
    if (!canStart.value) return null

    starting.value = true
    error.value = null

    try {
      return await api.create(payload.value)
    } catch (caught) {
      error.value = caught instanceof Error ? caught.message : 'exams.errors.start_failed'

      return null
    } finally {
      starting.value = false
    }
  }

  return {
    scope,
    organSlug,
    systemSlug,
    mode,
    count,
    difficulty,
    proctored,
    starting,
    error,
    available,
    scopeLabel,
    effectiveCount,
    timeLimitMinutes,
    canStart,
    payload,
    selectedOrgan,
    selectedSystem,
    totalQuestions,
    start,
  }
}
