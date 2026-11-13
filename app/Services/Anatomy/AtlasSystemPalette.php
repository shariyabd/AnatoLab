<?php

declare(strict_types=1);

namespace App\Services\Anatomy;

/**
 * The Body Atlas legend colours, one per body system.
 *
 * `body_systems` has no colour column, and a colour is a presentation choice
 * rather than anatomy, so it is curated here instead of migrated into the
 * taxonomy. The values are the warm "Atelier" family: saturated enough to
 * read as a 10 px legend dot or a hover-chip swatch on warm paper, muted
 * enough never to compete with the tissue colours of the organs themselves
 * (the atlas never repaints tissue with them — see
 * resources/js/anatomy/atlas/types.ts `AtlasSystemDto.color`).
 */
final class AtlasSystemPalette
{
    /**
     * @var array<string, string>
     */
    public const COLORS = [
        'cardiovascular' => '#C8553D',
        'respiratory' => '#4F86B0',
        'nervous' => '#8A68AE',
        'digestive' => '#C0852A',
        'urinary' => '#2F8F82',
        'sensory' => '#C46A8E',
        'integumentary' => '#A87858',
        'musculoskeletal' => '#9A5B3F',
        'endocrine' => '#6F8F3E',
        'lymphatic' => '#4E7F6B',
        'reproductive' => '#B0607A',
    ];

    /** A warm stone for a system added to the taxonomy after this map was written. */
    public const FALLBACK = '#8C7B6E';

    public static function colorFor(string $systemSlug): string
    {
        return self::COLORS[$systemSlug] ?? self::FALLBACK;
    }
}
