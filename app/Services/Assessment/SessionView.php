<?php

declare(strict_types=1);

namespace App\Services\Assessment;

use App\Models\AssessmentSession;
use App\Models\AssessmentSessionAnswer;
use App\Models\Organ;
use Illuminate\Support\Collection;

/**
 * Everything the Session payload is drawn from, loaded once.
 *
 * Carries the answer slots rather than their verdicts: AssessmentSessionResource
 * reads only `flagged` and whether a slot was answered (invariant 4).
 */
final readonly class SessionView
{
    /**
     * @param  Collection<int, AssessmentSessionAnswer>  $slots  ordered, question + options loaded
     * @param  Collection<string, Organ>  $organs  keyed by slug, published structures loaded
     */
    public function __construct(
        public AssessmentSession $session,
        public Collection $slots,
        public Collection $organs,
        /** Set when a difficulty filter was topped up from other levels. */
        public ?string $notice = null,
    ) {}
}
