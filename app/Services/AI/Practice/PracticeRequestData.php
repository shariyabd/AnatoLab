<?php

declare(strict_types=1);

namespace App\Services\AI\Practice;

/**
 * What a student asked the Quizmaster for (POST /api/v1/ai/practice, C3).
 *
 * Validated shape only; the FormRequest has already checked the organ is
 * published and the structure belongs to it.
 */
final readonly class PracticeRequestData
{
    public const MIN_COUNT = 5;

    public const MAX_COUNT = 15;

    public const DEFAULT_COUNT = 8;

    public function __construct(
        public string $organSlug,
        public ?int $structureId = null,
        public int $count = self::DEFAULT_COUNT,
    ) {}
}
