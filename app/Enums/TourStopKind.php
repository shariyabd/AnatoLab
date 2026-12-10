<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where a tour stop's content comes from (handover 31).
 *
 * structures and pathway stops play a DemonstrationScript built by handover
 * 30's builder; story plays one narration step; health shows approved
 * statements; assessment runs the tour's fixed practice set.
 */
enum TourStopKind: string
{
    case Structures = 'structures';
    case Pathway = 'pathway';
    case Story = 'story';
    case Health = 'health';
    case Assessment = 'assessment';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
