<?php

declare(strict_types=1);

namespace App\Services\Tours;

use App\Enums\TourProgressStatus;
use App\Models\TourProgress;

/**
 * A student's place in a tour (handover 31). `status` is null before they
 * start; `assessmentSessionId` is the public session uuid.
 */
final readonly class TourProgressView
{
    /**
     * @param  list<string>  $completedStopKeys
     */
    public function __construct(
        public ?TourProgressStatus $status,
        public ?string $currentStopKey,
        public array $completedStopKeys,
        public ?string $assessmentSessionId,
        public ?string $completedAt,
    ) {}

    public static function none(): self
    {
        return new self(null, null, [], null, null);
    }

    public static function fromModel(TourProgress $progress): self
    {
        $session = $progress->assessmentSession;

        return new self(
            status: $progress->status,
            currentStopKey: $progress->current_stop_key,
            completedStopKeys: $progress->completed_stop_keys,
            // Only ever the student's own session (TourAssessmentService stores
            // nothing else), checked again here for safety.
            assessmentSessionId: $session !== null && (int) $session->user_id === (int) $progress->user_id
                ? $session->uuid
                : null,
            completedAt: $progress->completed_at?->toIso8601String(),
        );
    }
}
