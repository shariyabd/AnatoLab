<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

/**
 * What one Quizmaster run produced.
 *
 * `source` is `ai` when a model wrote at least one stored question and
 * `offline` when every question came from the database templates — the value
 * POST /api/v1/ai/practice reports (handover 18 C3).
 */
final readonly class QuizBatch
{
    public const SOURCE_AI = 'ai';

    public const SOURCE_OFFLINE = 'offline';

    /**
     * @param  list<int>  $questionIds  stored, status `review`, in presentation order
     * @param  int  $rejected  model-written items the validator refused
     */
    public function __construct(
        public array $questionIds,
        public string $source,
        public int $rejected = 0,
    ) {}
}
