<?php

declare(strict_types=1);

namespace App\Services\Assessment;

/**
 * The outcome of AssessmentSessionService::answer().
 *
 * `feedback` is null in exam mode: nothing about correctness leaves the server
 * until the session is submitted.
 */
final readonly class SessionAnswerResult
{
    public function __construct(
        public bool $recorded,
        public ?AnswerFeedback $feedback = null,
    ) {}
}
