<?php

declare(strict_types=1);

namespace App\Http\Resources\Lessons;

use App\Services\Lessons\KnowledgeCheckResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The verdict on one knowledge-check answer.
 *
 * Uses the reveal names handover 18 (C2) fixed for every post-answer payload —
 * `wasCorrect`, `correctLabel` — never `is_correct` or an option id. It is
 * only ever built after the attempt was recorded, which is what makes naming
 * the right answer safe (docs/architecture.md §9).
 *
 * @property KnowledgeCheckResult $resource
 */
final class KnowledgeCheckResultResource extends JsonResource
{
    public function __construct(KnowledgeCheckResult $result)
    {
        parent::__construct($result);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'wasCorrect' => $this->resource->wasCorrect,
            'correctLabel' => $this->resource->correctLabel,
            'explanation' => $this->resource->explanation,
        ];
    }
}
