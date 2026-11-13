<?php

declare(strict_types=1);

namespace App\Http\Resources\Assessment;

use App\Services\Assessment\SessionAnswerResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The response to answering a session question (C2).
 *
 * Practice: `{recorded, feedback: {wasCorrect, correctLabel, correctStructureId?,
 * explanation}}`, sent only after the attempt is written. Exam: `{recorded}`
 * and nothing else — the paper is not marked until submit.
 *
 * @property-read SessionAnswerResult $resource
 */
final class SessionAnswerResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $feedback = $this->resource->feedback;

        if ($feedback === null) {
            return ['recorded' => $this->resource->recorded];
        }

        return [
            'recorded' => $this->resource->recorded,
            'feedback' => [
                'wasCorrect' => $feedback->wasCorrect,
                'correctLabel' => $feedback->correctLabel,
                'correctStructureId' => $feedback->correctStructureId === null
                    ? null
                    : (string) $feedback->correctStructureId,
                'explanation' => $feedback->explanation,
            ],
        ];
    }
}
