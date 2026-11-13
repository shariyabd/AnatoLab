<?php

declare(strict_types=1);

namespace App\Services\Assessment;

/**
 * Practice-mode feedback on an answer that has already been recorded.
 *
 * Uses C2's reveal names (`wasCorrect`, `correctLabel`, `correctStructureId`)
 * and is only ever built after AssessmentService::recordAttempt() has written
 * the attempt — the same "a reveal costs a recorded attempt" rule the quiz
 * follows (docs/architecture.md §9).
 */
final readonly class AnswerFeedback
{
    public function __construct(
        public bool $wasCorrect,
        public string $correctLabel,
        public ?int $correctStructureId,
        public ?string $explanation,
    ) {}
}
