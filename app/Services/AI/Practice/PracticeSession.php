<?php

declare(strict_types=1);

namespace App\Services\AI\Practice;

use App\Models\AssessmentSession;

/**
 * A started AI practice session and how its questions were made.
 *
 * `generated` counts the Quizmaster's questions that made it into the paper;
 * the rest were topped up from the published bank. `source` is the
 * Quizmaster's: `ai` when a model wrote at least one question, else `offline`.
 */
final readonly class PracticeSession
{
    public function __construct(
        public AssessmentSession $session,
        public int $generated,
        public string $source,
    ) {}
}
