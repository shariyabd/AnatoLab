<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabel;

/**
 * How an assessment session treats an answer (handover 18, C2).
 *
 * `practice` grades each answer the moment it arrives and reveals the verdict;
 * `exam` holds answers — changeable — until the whole session is submitted,
 * and reveals nothing before then.
 */
enum AssessmentMode: string
{
    use TranslatesLabel;

    case Practice = 'practice';
    case Exam = 'exam';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
