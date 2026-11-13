<?php

declare(strict_types=1);

namespace App\Services\Assessment;

use App\Models\AssessmentSession;
use App\Models\Certificate;

/**
 * A finished session, graded and explained (handover 18, C2 `Result`).
 *
 * Public by contract: the Examiner debrief (C3) reads it to write its summary.
 */
final readonly class SessionResult
{
    /**
     * @param  list<OrganScore>  $byOrgan
     * @param  list<WeakStructure>  $weakStructures  most-missed first
     * @param  list<ReviewItem>  $review  in the order the questions were asked
     */
    public function __construct(
        public AssessmentSession $session,
        public int $score,
        public int $maxScore,
        public float $percent,
        public bool $passed,
        public int $durationSeconds,
        public array $byOrgan,
        public array $weakStructures,
        public IntegritySummary $integrity,
        public array $review,
        public ?Certificate $certificate,
    ) {}
}
