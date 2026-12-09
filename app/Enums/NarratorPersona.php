<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * An optional on-screen guide (handover 24). Presentation and prompt tone
 * only: a persona never changes a fact, a grade or what is taught.
 */
enum NarratorPersona: string
{
    case None = 'none';
    case HeartBuddy = 'heart_buddy';
    case LabGuide = 'lab_guide';
    case Professor = 'professor';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
