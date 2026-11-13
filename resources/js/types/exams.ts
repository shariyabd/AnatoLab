/**
 * Page-side types for assessment sessions — handover 18, contract C2.
 *
 * Mirrors the JSON the W2-EXAM-BE resources emit (camelCase, `{data}`
 * envelopes stripped by the client). The anatomy DTO is re-exported rather
 * than restated, for the reason `types/quiz.ts` gives.
 *
 * **`ExamSession` carries no correctness.** Questions have no answer field,
 * and `answers` records only that a question was answered and whether it was
 * flagged (invariant 4). Correctness reaches the browser in exactly two
 * shapes, both *after* the student committed: `PracticeFeedback` (practice
 * mode, per answer) and `ExamResult` (after submit). Both use the contract's
 * names — `wasCorrect`, `correctLabel`, `correctStructureId`.
 */

export type { OrganDto, StructureDto, StructureId } from '@/anatomy/types'

import type { OrganDto } from '@/anatomy/types'

export type ExamMode = 'practice' | 'exam'

export type ExamStatus = 'in_progress' | 'submitted' | 'expired'

export type ExamScopeType = 'organ' | 'system' | 'mixed' | 'ai'

export type ExamQuestionType = 'mcq' | 'spatial' | 'short_answer'

export type IntegrityEventType =
  | 'tab_hidden'
  | 'window_blur'
  | 'fullscreen_exit'
  | 'copy_attempt'
  | 'paste_attempt'
  | 'context_menu'
  | 'camera_denied'
  | 'camera_lost'
  | 'devtools_suspected'

export interface ExamOption {
  readonly id: string
  readonly label: string
  readonly value: string
}

export interface ExamQuestion {
  readonly id: string
  readonly type: ExamQuestionType
  readonly question: string
  readonly difficulty: number
  readonly organSlug: string
  /** The authored hint in practice mode; always null in exam mode. */
  readonly hint?: string | null
  /** Empty for spatial and short-answer questions. */
  readonly options: readonly ExamOption[]
}

export interface ExamAnswerState {
  readonly answered: boolean
  readonly flagged: boolean
}

export interface ExamSession {
  readonly id: string
  readonly title: string
  readonly mode: ExamMode
  readonly status: ExamStatus
  readonly passMark: number
  readonly timeLimitSeconds: number | null
  readonly startedAt: string
  readonly expiresAt: string | null
  readonly remainingSeconds: number | null
  readonly proctored: boolean
  /** A proctored exam's clock waits for Begin (POST …/begin); until then it has no deadline. */
  readonly awaitingStart?: boolean
  /** Set when a difficulty filter was topped up from neighbouring levels. */
  readonly notice?: string | null
  readonly questions: readonly ExamQuestion[]
  readonly organs: Readonly<Record<string, OrganDto>>
  readonly answers: Readonly<Record<string, ExamAnswerState>>
}

/** Practice mode only: the server's verdict on one committed answer. */
export interface PracticeFeedback {
  readonly wasCorrect: boolean
  readonly correctLabel: string
  readonly correctStructureId?: string | null
  readonly explanation: string | null
}

export interface AnswerResponse {
  readonly recorded: boolean
  readonly feedback?: PracticeFeedback
}

export interface ResultByOrgan {
  readonly slug: string
  readonly name: string
  readonly correct: number
  readonly total: number
  readonly percent: number
}

export interface WeakStructure {
  readonly id: string
  readonly name: string
  readonly organSlug: string
  readonly missed: number
}

export interface IntegritySummary {
  readonly eventCount: number
  readonly byType: Readonly<Partial<Record<IntegrityEventType, number>>>
  readonly flagged: boolean
}

export interface ReviewItem {
  readonly questionId: string
  readonly question: string
  readonly type: ExamQuestionType
  readonly yourAnswer: string | null
  readonly correctLabel: string
  readonly wasCorrect: boolean
  readonly explanation: string | null
}

export interface CertificateLink {
  readonly code: string
  readonly url: string
}

export interface ExamResult {
  readonly id: string
  readonly title: string
  readonly mode: ExamMode
  readonly score: number
  readonly maxScore: number
  readonly percent: number
  readonly passed: boolean
  readonly passMark: number
  readonly durationSeconds: number
  readonly byOrgan: readonly ResultByOrgan[]
  readonly weakStructures: readonly WeakStructure[]
  readonly integrity: IntegritySummary
  readonly review: readonly ReviewItem[]
  readonly certificate: CertificateLink | null
}

/** One row of GET /api/v1/assessments and of the Exams/Index `history` prop. */
export interface HistoryItem {
  readonly id: string
  readonly title: string
  readonly mode: ExamMode
  readonly status: ExamStatus
  readonly percent: number | null
  readonly passed: boolean | null
  readonly submittedAt: string | null
  readonly questionCount: number
}

export interface ExamScopeOrgan {
  readonly slug: string
  readonly name: string
  readonly system: { readonly slug: string; readonly name: string }
  readonly questionCount: number
  readonly thumbnailUrl: string | null
  readonly accentColor: string
}

export interface ExamScopeSystem {
  readonly slug: string
  readonly name: string
  readonly organCount: number
  readonly questionCount: number
}

export interface ExamScopes {
  readonly organs: readonly ExamScopeOrgan[]
  readonly systems: readonly ExamScopeSystem[]
}

export interface ExamStats {
  readonly taken: number
  readonly passed: number
  readonly averagePercent: number | null
  readonly certificates: number
}

/** Body of POST /api/v1/assessments (snake_case, as the FormRequest reads it). */
export interface CreateAssessmentPayload {
  readonly scope_type: ExamScopeType
  readonly scope_slug?: string | null
  readonly mode: ExamMode
  readonly question_count: number
  readonly difficulty?: number | null
  readonly timed: boolean
  readonly proctored: boolean
}

/** Body of POST /api/v1/assessments/{id}/answers. */
export interface AnswerPayload {
  readonly question_id: string | number
  readonly selected_option_id?: string | number | null
  readonly selected_structure_id?: string | number | null
  readonly answer_text?: string | null
  readonly time_spent_ms: number
  readonly hint_used: boolean
  readonly flagged?: boolean
}

/** POST /api/v1/assessments/{id}/debrief (contract C3). */
export interface ExamDebrief {
  readonly summary: string
  readonly strengths: readonly string[]
  readonly focus: readonly string[]
  readonly nextSteps: readonly { readonly title: string; readonly href: string }[]
  /** Whether a model phrased the summary or the templated fallback did. */
  readonly source?: 'ai' | 'offline'
}

/** Certificates/Show page prop. */
export interface CertificateDto {
  readonly code: string
  readonly title: string
  readonly scopeLabel: string
  readonly percent: number
  readonly issuedAt: string
  readonly holderName: string
  readonly verified: true
}
