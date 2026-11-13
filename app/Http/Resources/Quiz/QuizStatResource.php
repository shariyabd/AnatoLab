<?php

declare(strict_types=1);

namespace App\Http\Resources\Quiz;

use App\Services\Assessment\QuizStat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One student's record on one organ's quiz. Mirrors `QuizStatDto` in
 * resources/js/types/quiz.ts. Counts of recorded verdicts only; no question,
 * option or answer is named (invariant 4).
 *
 * @property QuizStat $resource
 */
final class QuizStatResource extends JsonResource
{
    public function __construct(QuizStat $stat)
    {
        parent::__construct($stat);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'answered' => $this->resource->answered,
            'correct' => $this->resource->correct,
            'accuracy' => $this->resource->accuracy,
            'bestExamPercent' => $this->resource->bestExamPercent,
            'bestAccuracy' => $this->resource->bestAccuracy(),
        ];
    }
}
