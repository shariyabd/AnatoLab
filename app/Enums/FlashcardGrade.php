<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How well a student recalled a flashcard (handover 18, contract C4).
 *
 * The four buttons on the review card, in the order they are shown. Values are
 * contract: they are what `POST /api/v1/flashcards/{id}/review` accepts and
 * what resources/js/types/flashcards.ts mirrors.
 *
 * Self-graded by design. A flashcard is a memory prompt, not an assessment:
 * nothing about a grade is checked against an answer key, so nothing here
 * feeds mastery (which is computed from graded `attempts` only).
 */
enum FlashcardGrade: string
{
    case Again = 'again';
    case Hard = 'hard';
    case Good = 'good';
    case Easy = 'easy';

    /**
     * SM-2's recall quality, 0–5. Again is a failed recall; the other three
     * are the passing qualities 3, 4 and 5.
     */
    public function quality(): int
    {
        return match ($this) {
            self::Again => 0,
            self::Hard => 3,
            self::Good => 4,
            self::Easy => 5,
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
