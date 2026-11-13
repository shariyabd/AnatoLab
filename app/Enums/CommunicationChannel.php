<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How one body part talks to another in an organ story (handover 19, C4).
 *
 * Stored inside `organ_stories.communication` JSON rather than as a column,
 * so this enum is the validator's list and the client's icon key.
 */
enum CommunicationChannel: string
{
    case Nerve = 'nerve';
    case Hormone = 'hormone';
    case Blood = 'blood';
    case Lymph = 'lymph';
    case Mechanical = 'mechanical';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
