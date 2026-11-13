<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabel;

/**
 * Where a session's questions are drawn from.
 *
 * `organ` and `system` name their source by slug. `mixed` spans every organ and
 * leans toward the student's weakest structures. `ai` is a hand-picked set —
 * AI-generated practice — created through
 * AssessmentSessionService::startWithQuestions(), never by random selection.
 */
enum AssessmentScope: string
{
    use TranslatesLabel;

    case Organ = 'organ';
    case System = 'system';
    case Mixed = 'mixed';
    case Ai = 'ai';

    /**
     * Scopes a student may ask the random selector for.
     *
     * @return list<string>
     */
    public static function selectable(): array
    {
        return [self::Organ->value, self::System->value, self::Mixed->value];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
