<?php

declare(strict_types=1);

namespace App\Services\Assessment;

use App\Enums\QuestionType;

/** One question of a finished session, with the answer revealed. */
final readonly class ReviewItem
{
    public function __construct(
        public int $questionId,
        public string $question,
        public QuestionType $type,
        public ?string $yourAnswer,
        public string $correctLabel,
        public bool $wasCorrect,
        public ?string $explanation,
    ) {}
}
