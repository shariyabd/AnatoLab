<?php

declare(strict_types=1);

namespace App\Services\Lessons;

/**
 * The verdict on one answered knowledge check.
 *
 * Only ever built after the answer has been graded and written as an attempt,
 * so revealing the correct label here is the same reveal a quiz answer makes
 * (invariant 4: correctness is decided server-side and shown afterwards).
 */
final readonly class KnowledgeCheckResult
{
    public function __construct(
        public bool $wasCorrect,
        public string $correctLabel,
        public ?string $explanation,
    ) {}
}
