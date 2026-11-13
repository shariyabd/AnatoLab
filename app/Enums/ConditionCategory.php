<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabel;

/**
 * What kind of thing an organ condition is (handover 19, contract C4).
 *
 * The labels are English; the client localises by the value
 * (`body.condition_category.<value>`), not by this text.
 */
enum ConditionCategory: string
{
    use TranslatesLabel;

    case Lifestyle = 'lifestyle';
    case Disease = 'disease';
    case Injury = 'injury';
    case Ageing = 'ageing';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
