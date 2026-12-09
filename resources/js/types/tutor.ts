/**
 * The tutor API's wire shapes.
 *
 * Mirrors app/Http/Resources/AI/* the same way resources/js/anatomy/types.ts
 * mirrors Handover 03's Resources: change one and change the other in the same
 * commit, or PHP emits a key nothing reads and TypeScript types a key nothing
 * sends (docs/feature-plan.md §7.8).
 *
 * `sources` is always an empty array until Handover 11 implements retrieval.
 * The type is not optional for that reason — the panel renders citations today
 * and simply has none to render, so landing retrieval changes no frontend code.
 */

export type TutorTask = 'ask' | 'explain' | 'hint'

export interface TutorSource {
  readonly id: string
  readonly title: string
  readonly excerpt: string
}

export interface TutorReply {
  readonly answer: string
  readonly followUpQuestions: readonly string[]
  readonly sources: readonly TutorSource[]
  /** Set whenever `sources` is empty: the tutor saying which grounding it used. */
  readonly sourceNote: string | null
  readonly conversationId: number
  /**
   * Where the answer was composed (handover 18, W2-AI-BE, additive). `offline`
   * means the grounded composer answered from course notes with no model.
   * Absent on older servers.
   */
  readonly source?: TutorReplySource
  /**
   * Validated 3D actions (handover 21, additive): `{type, ...params}`. Typed
   * loosely on purpose — the viewer's command runner re-validates every one
   * before anything reaches the model. Absent on older servers; always empty
   * for a hint.
   */
  readonly actions?: readonly TutorActionPayload[]
}

/** One tutor action as the server sends it; `ViewerCommandRunner` checks the rest. */
export interface TutorActionPayload {
  readonly type: string
  readonly [param: string]: unknown
}

export type TutorReplySource = 'ai' | 'offline'

export interface TutorMessage {
  readonly id: number
  readonly role: 'user' | 'assistant'
  readonly content: string
  readonly createdAt: string | null
}

export interface TutorConversation {
  readonly id: number
  readonly title: string
  readonly contextType: string
  readonly contextId: number | null
  readonly updatedAt: string | null
  readonly messages?: readonly TutorMessage[]
}

/** What the panel is currently anchored to. Both may be absent. */
export interface TutorSubject {
  readonly organSlug?: string | null
  readonly organName?: string | null
  readonly structureId?: number | null
  readonly structureName?: string | null
}

/** A turn as the panel holds it, before it has an id from the server. */
export interface TutorTurn {
  readonly key: string
  readonly role: 'user' | 'assistant'
  readonly content: string
  readonly sources?: readonly TutorSource[]
  readonly sourceNote?: string | null
  readonly followUps?: readonly string[]
  /** Which button produced the turn, for the assistant badge. */
  readonly task?: TutorTask
  readonly source?: TutorReplySource
  /** The reply's 3D actions (handover 21), kept so the turn can replay them. */
  readonly actions?: readonly TutorActionPayload[]
}

/** A small marker in a thread where the student switched structure. */
export interface TutorDivider {
  readonly key: string
  readonly role: 'divider'
  readonly label: string
}

export type TutorEntry = TutorTurn | TutorDivider

/* ------------------------------------------------------------------------- *
 * Agents, practice and the study coach — handover 18 contract C3.
 * ------------------------------------------------------------------------- */

export type TutorAgentKey = 'tutor' | 'quizmaster' | 'coach' | 'examiner' | (string & {})

/** GET /api/v1/ai/agents */
export interface TutorAgent {
  readonly key: TutorAgentKey
  readonly name: string
  readonly role: string
  readonly description: string
}

/** POST /api/v1/ai/practice */
export interface PracticeSessionResponse {
  readonly sessionId: string
  readonly generated: number
  readonly source: TutorReplySource
}

export interface StudyPlanFocusArea {
  readonly organSlug: string
  readonly structureId?: number | null
  readonly name: string
  readonly reason: string
  readonly masteryPercent: number
}

export type StudyPlanStepKind =
  | 'lesson'
  | 'quiz'
  | 'practice'
  | 'exam'
  | 'review'
  | 'flashcards'
  | 'explore'
  | 'atlas'
  | 'mission'
  | 'simulation'
  | 'tutor'
  | (string & {})

export interface StudyPlanStep {
  readonly kind: StudyPlanStepKind
  readonly title: string
  readonly detail: string
  readonly href: string | null
}

/** POST /api/v1/ai/study-plan */
export interface StudyPlan {
  readonly summary: string
  readonly focusAreas: readonly StudyPlanFocusArea[]
  readonly steps: readonly StudyPlanStep[]
  /** Whether a model phrased the summary or the templated fallback did. */
  readonly source?: TutorReplySource
}

/* ------------------------------------------------------------------------- *
 * Point-and-Ask — handover 22 (additive request fields).
 * ------------------------------------------------------------------------- */

/** Mirrors App\Enums\TutorIntent. */
export type TutorIntent =
  'what_is' | 'function' | 'importance' | 'connections' | 'failure' | 'keep_healthy' | 'free'

/** The 3D view when the student asked, as the tutor requests send it. */
export interface PointAskView {
  readonly nearest_preset:
    'anterior' | 'posterior' | 'left' | 'right' | 'superior' | 'inferior' | null
  readonly isolated: boolean
  readonly layer: 'solid' | 'wireframe' | 'section'
  readonly cross_section: boolean
}

/** Extra context a tutor request may carry. Every field is optional. */
export interface TutorAskContext {
  readonly intent?: TutorIntent | null
  readonly lessonSlug?: string | null
  readonly view?: PointAskView | null
}

/** One tapped chip, handed to the tutor panel to send. */
export interface PendingQuestion {
  readonly intent: TutorIntent
  readonly text: string
}
