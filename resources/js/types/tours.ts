/**
 * Guided anatomy tours — handover 31. Mirrors App\Http\Resources\Tours\*.
 *
 * Every key is camelCase and there is no answer key anywhere: the closing
 * check is an ordinary practice `ExamSession`, graded by the server.
 */

import type { DemonstrationScript } from '@/anatomy/commands/demonstration'

export type TourStopKind = 'structures' | 'pathway' | 'story' | 'health' | 'assessment'

export interface TourSummary {
  readonly slug: string
  readonly title: string
  readonly summary: string | null
  readonly organSlug: string
  /** Seconds over the stops available to this student. */
  readonly estimatedSeconds: number
  readonly stopCount: number
}

export interface TourHealthStatement {
  readonly id: number
  readonly body: string
  readonly source: { readonly title: string; readonly publisher: string; readonly url: string }
}

export interface TourStopDto {
  readonly key: string
  readonly kind: TourStopKind
  readonly title: string
  readonly estimatedSeconds: number
  /** False: nothing to show for this student right now; the page skips it. */
  readonly available: boolean
  /** structures | pathway | story */
  readonly script: DemonstrationScript | null
  /** health, only when available: approved statements with their source. */
  readonly statements?: readonly TourHealthStatement[]
  /** assessment */
  readonly questionCount?: number
}

export interface TourProgressDto {
  readonly status: 'in_progress' | 'completed' | null
  readonly currentStopKey: string | null
  readonly completedStopKeys: readonly string[]
  /** The public uuid of the closing practice session. */
  readonly assessmentSessionId: string | null
  readonly completedAt: string | null
}

export interface TourDto extends TourSummary {
  readonly stops: readonly TourStopDto[]
  readonly progress: TourProgressDto
}

export type TourProgressEvent =
  | { readonly event: 'start' }
  | { readonly event: 'reached' | 'completed'; readonly stopKey: string }
