<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The illustrative pathology looks the viewer can draw on a healthy mesh
 * (handover 19, contract C5).
 *
 * Mirrors `PATHOLOGY_PRESET_KEYS` in resources/js/anatomy/pathology/presets.ts
 * exactly. A condition may name only one of these as its `visual_preset`, so a
 * content file cannot ask the viewer for a look it cannot draw. Adding a case
 * here without adding the preset there ships a condition that renders as the
 * healthy organ.
 */
enum PathologyPreset: string
{
    case TarDeposits = 'tar-deposits';
    case FattyInfiltration = 'fatty-infiltration';
    case NodularScarring = 'nodular-scarring';
    case Enlargement = 'enlargement';
    case Atrophy = 'atrophy';
    case PlaqueNarrowing = 'plaque-narrowing';
    case Stones = 'stones';
    case Inflammation = 'inflammation';
    case Clouding = 'clouding';
    case Ulceration = 'ulceration';
    case Demineralisation = 'demineralisation';
    case Fracture = 'fracture';
    case TumourMass = 'tumour-mass';
    case Swelling = 'swelling';
    case Haemorrhage = 'haemorrhage';
    case Discolouration = 'discolouration';
    case Cysts = 'cysts';
    case Thinning = 'thinning';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
