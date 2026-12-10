<?php

declare(strict_types=1);

namespace App\Services\Tours;

use App\Enums\TourStopKind;
use App\Services\Demo\DemonstrationScript;
use App\Services\Health\HealthStatementView;

/**
 * One stop as one student sees it (handover 31).
 *
 * `script` is set for structures, pathway and story stops that are
 * available; `statements` only for an available health stop; `questionCount`
 * only for an assessment stop. An unavailable stop carries none of them and is
 * skipped by the client — never replaced with placeholder content.
 */
final readonly class TourStopView
{
    /**
     * @param  list<HealthStatementView>|null  $statements
     */
    public function __construct(
        public string $key,
        public TourStopKind $kind,
        public string $title,
        public int $estimatedSeconds,
        public bool $available,
        public ?DemonstrationScript $script = null,
        public ?array $statements = null,
        public ?int $questionCount = null,
    ) {}
}
