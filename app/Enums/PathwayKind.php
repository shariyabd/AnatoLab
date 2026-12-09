<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What travels along an anatomy pathway (handover 20).
 *
 * Labels for the UI live in lang/<locale>/ui/graph.json under `graph.kind.*`.
 */
enum PathwayKind: string
{
    case BloodFlow = 'blood_flow';
    case Airway = 'airway';
    case Oxygen = 'oxygen';
    case Digestive = 'digestive';
    case Neural = 'neural';
    case Urinary = 'urinary';
    case Lymph = 'lymph';
    case Hormonal = 'hormonal';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
