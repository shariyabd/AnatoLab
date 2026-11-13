/**
 * Page-side types for spaced-repetition flashcards — handover 18, contract C4.
 *
 * Mirrors `App\Http\Resources\Flashcards\*`. Ids are strings, as everywhere.
 *
 * Nothing here is an answer key (invariant 4): a flashcard is self-graded
 * recall, and the structure's name is already in every OrganDto.
 */
import type { OrganDto } from '@/anatomy/types'

/** Mirrors App\Enums\FlashcardGrade, in button order. */
export type FlashcardGrade = 'again' | 'hard' | 'good' | 'easy'

export const FLASHCARD_GRADES: readonly FlashcardGrade[] = ['again', 'hard', 'good', 'easy']

/** The back of the card. */
export interface FlashcardStructureDto {
  readonly id: string
  readonly name: string
  readonly taTerm: string | null
  readonly description: string | null
  readonly function: string | null
}

/** One card in the review queue. Mirrors DueFlashcardResource. */
export interface DueFlashcardDto {
  readonly id: string
  readonly dueAt: string
  readonly isNew: boolean
  readonly repetitions: number
  readonly lapses: number
  readonly structure: FlashcardStructureDto
  readonly organ: OrganDto
  /** Seconds until due for each grade — the scheduler's own preview. */
  readonly intervals: Readonly<Record<FlashcardGrade, number>>
}

/** Mirrors FlashcardStatsResource. */
export interface FlashcardStatsDto {
  readonly due: number
  readonly total: number
  readonly reviewedToday: number
  readonly nextDueAt: string | null
}

/** Mirrors FlashcardCardResource. */
export interface FlashcardCardDto {
  readonly id: string
  readonly structureId: string
  readonly dueAt: string
  readonly intervalDays: number
  readonly repetitions: number
  readonly lapses: number
}

/** A badge newly earned by a review. Mirrors AchievementResource. */
export interface EarnedBadgeDto {
  readonly slug: string
  readonly name: string
  readonly description: string
  readonly icon: string
}

/** Mirrors FlashcardReviewResource. */
export interface FlashcardReviewDto {
  readonly card: FlashcardCardDto
  readonly xpAwarded: number
  readonly xp: number
  readonly level: number
  readonly streakDays: number
  readonly newlyEarned: readonly EarnedBadgeDto[]
}
