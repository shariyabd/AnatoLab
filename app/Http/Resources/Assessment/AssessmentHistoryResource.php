<?php

declare(strict_types=1);

namespace App\Http\Resources\Assessment;

use App\Models\AssessmentSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of a student's assessment history (C2 list shape).
 *
 * `percent` and `passed` are null while the session is in progress.
 *
 * @mixin AssessmentSession
 */
final class AssessmentHistoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $finished = $this->status->isFinished();

        return [
            'id' => $this->uuid,
            'title' => $this->title,
            'mode' => $this->mode->value,
            'status' => $this->status->value,
            'percent' => $finished && $this->percent !== null ? (float) $this->percent : null,
            'passed' => $finished ? (bool) $this->passed : null,
            'submittedAt' => $this->submitted_at?->toIso8601String(),
            'questionCount' => $this->question_count,
        ];
    }
}
