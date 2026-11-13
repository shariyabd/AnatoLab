<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabel;

/**
 * Where an assessment session is in its life.
 *
 * `expired` is a finished session like `submitted`, but one the clock closed
 * rather than the student: a timed session past its deadline is auto-submitted
 * on its next access.
 */
enum AssessmentStatus: string
{
    use TranslatesLabel;

    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Expired = 'expired';

    public function isFinished(): bool
    {
        return $this !== self::InProgress;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
