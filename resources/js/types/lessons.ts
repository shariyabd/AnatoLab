/**
 * Page-side types for lessons.
 *
 * Mirrors `App\Http\Resources\Lessons\*`. The organ is re-exported from
 * `@/types/explore` rather than restated: a lesson's exploration steps hand
 * `lesson.organ` straight to `ViewerStage`, so it must be the same `OrganDto`
 * the frozen contract in `resources/js/anatomy/types.ts` describes
 * (docs/feature-plan.md §7.8).
 */

import type { OrganDto } from '@/types/explore'

export type { OrganDto, StructureDto, StructureId } from '@/types/explore'

/** Mirrors `App\Enums\LessonStepType`. */
export type LessonStepType =
  'objective' | 'exploration' | 'explanation' | 'activity' | 'knowledge_check' | 'reflection'

/** Mirrors `App\Enums\DifficultyPreference`, which lessons are graded on. */
export type LessonDifficulty = 'beginner' | 'intermediate' | 'advanced'

/** Mirrors `App\Enums\LessonProgressStatus`. A student with no row has `null`. */
export type LessonProgressStatus = 'in_progress' | 'completed'

export interface LessonProgressDto {
  readonly status: LessonProgressStatus
  readonly progressPercent: number
  readonly completedAt: string | null
  /** When the student last moved through the lesson; drives "continue where you left off". */
  readonly updatedAt?: string | null
}

// ------------------------------------------------------------ step payloads

export interface ObjectivePayload {
  readonly body: string
  readonly outcomes: readonly string[]
}

/** `structures` holds structure *slugs*, resolved against `lesson.organ`. */
export interface ExplorationPayload {
  readonly instruction: string
  readonly structures: readonly string[]
}

export interface ExplanationPayload {
  readonly blocks: readonly { readonly heading: string | null; readonly body: string }[]
}

/** Same shape as exploration, but the order is the point. */
export interface ActivityPayload {
  readonly instruction: string
  readonly structures: readonly string[]
}

/** One choice in a knowledge check: an id to send back and a label to show. Nothing else. */
export interface KnowledgeCheckOption {
  readonly id: string
  readonly label: string
}

/**
 * A graded multiple-choice question inside a lesson.
 *
 * Rebuilt server-side by `LessonResource`, never passed through: the options
 * are ids and labels only, so nothing on this object says which one is right
 * (invariant 4). An empty `options` list means no graded question is bound to
 * the step, and it renders as an ungraded self-check.
 */
export interface KnowledgeCheckPayload {
  readonly prompt: string
  readonly reference: string
  readonly options: readonly KnowledgeCheckOption[]
}

/**
 * The server's verdict on one knowledge-check answer, from
 * `POST /api/v1/lessons/{lesson}/steps/{step}/check`. Arrives only after the
 * answer was recorded as an attempt.
 */
export interface KnowledgeCheckVerdict {
  readonly wasCorrect: boolean
  readonly correctLabel: string
  readonly explanation: string | null
}

/** One answered knowledge check, as the lesson page remembers it between steps. */
export interface KnowledgeCheckAnswer {
  readonly optionId: string
  readonly verdict: KnowledgeCheckVerdict
}

export interface ReflectionPayload {
  readonly prompt: string
  readonly placeholder: string
}

interface LessonStepBase<TType extends LessonStepType, TPayload> {
  /** Authored server-side, and what `POST /lessons/{lesson}/progress` sends back. */
  readonly index: number
  readonly type: TType
  /** The step type's own display name, from the PHP enum. */
  readonly label: string
  /** The author's title for this step. */
  readonly title: string
  readonly payload: TPayload
}

/**
 * A discriminated union rather than a bag of optional keys.
 *
 * `LessonResource` drops any step whose type it does not recognise, so a step
 * that reaches the client is always one of these six.
 */
export type LessonStep =
  | LessonStepBase<'objective', ObjectivePayload>
  | LessonStepBase<'exploration', ExplorationPayload>
  | LessonStepBase<'explanation', ExplanationPayload>
  | LessonStepBase<'activity', ActivityPayload>
  | LessonStepBase<'knowledge_check', KnowledgeCheckPayload>
  | LessonStepBase<'reflection', ReflectionPayload>

// ------------------------------------------------------------------ lessons

export interface LessonOrganSummary {
  readonly slug: string
  readonly name: string
  readonly accentColor: string
  /** Absolute URL of the organ's transparent thumbnail, or null until one is rendered. */
  readonly thumbnailUrl?: string | null
  readonly bodySystem: { readonly slug: string; readonly name: string } | null
}

/** One card in the library. Mirrors `LessonSummaryResource` — no `steps`. */
export interface LessonCard {
  readonly id: string
  readonly slug: string
  readonly title: string
  readonly description: string | null
  readonly objective: string
  readonly difficulty: LessonDifficulty
  readonly estimatedMinutes: number
  readonly stepCount: number
  readonly organ?: LessonOrganSummary
  readonly progress: LessonProgressDto | null
}

/** One lesson in full. Mirrors `LessonResource`. */
export interface LessonDto {
  readonly id: string
  readonly slug: string
  readonly title: string
  readonly description: string | null
  readonly objective: string
  readonly difficulty: LessonDifficulty
  readonly estimatedMinutes: number
  readonly stepCount: number
  readonly steps: readonly LessonStep[]
  readonly organ: OrganDto
  readonly progress: LessonProgressDto | null
}

/** The library's active filters, echoed back by the controller. */
export interface LessonFilters {
  readonly organ: string | null
  readonly system: string | null
  readonly difficulty: LessonDifficulty | null
}
