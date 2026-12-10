<?php

declare(strict_types=1);

namespace App\Services\Tours;

/**
 * A tour for one student (handover 31). `estimatedSeconds` is the sum over
 * the stops that are available to them; `stopCount` counts those stops.
 * `stops` and `progress` are null in a summary listing.
 */
final readonly class TourView
{
    /**
     * @param  list<TourStopView>|null  $stops
     */
    public function __construct(
        public string $slug,
        public string $title,
        public ?string $summary,
        public string $organSlug,
        public int $estimatedSeconds,
        public int $stopCount,
        public ?array $stops = null,
        public ?TourProgressView $progress = null,
    ) {}
}
