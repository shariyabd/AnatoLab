<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabel;

/**
 * Whether a nutrition statement is about something to eat more or less of
 * (handover 36).
 */
enum NutritionRole: string
{
    use TranslatesLabel;

    case Encourage = 'encourage';
    case Limit = 'limit';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
