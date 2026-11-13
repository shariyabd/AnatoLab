<?php

declare(strict_types=1);

namespace App\Http\Resources\Assessment;

use App\Services\Assessment\OrganScore;
use App\Services\Assessment\ReviewItem;
use App\Services\Assessment\SessionResult;
use App\Services\Assessment\WeakStructure;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The `Result` payload of handover 18, C2.
 *
 * Reveals answers — legitimately: it is only ever built for a finished session
 * (AssessmentSessionService::result() refuses otherwise), and it uses C2's
 * reveal names (`wasCorrect`, `correctLabel`), never a raw answer-key column.
 *
 * @property-read SessionResult $resource
 */
final class SessionResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $result = $this->resource;
        $session = $result->session;

        return [
            'id' => $session->uuid,
            'title' => $session->title,
            'mode' => $session->mode->value,
            'score' => $result->score,
            'maxScore' => $result->maxScore,
            'percent' => $result->percent,
            'passed' => $result->passed,
            'passMark' => $session->pass_mark,
            'durationSeconds' => $result->durationSeconds,
            'byOrgan' => array_map(static fn (OrganScore $organ): array => [
                'slug' => $organ->slug,
                'name' => $organ->name,
                'correct' => $organ->correct,
                'total' => $organ->total,
                'percent' => $organ->percent(),
            ], $result->byOrgan),
            'weakStructures' => array_map(static fn (WeakStructure $structure): array => [
                'id' => (string) $structure->id,
                'name' => $structure->name,
                'organSlug' => $structure->organSlug,
                'missed' => $structure->missed,
            ], $result->weakStructures),
            'integrity' => [
                'eventCount' => $result->integrity->eventCount,
                'byType' => (object) $result->integrity->byType,
                'flagged' => $result->integrity->flagged,
            ],
            'review' => array_map(static fn (ReviewItem $item): array => [
                'questionId' => (string) $item->questionId,
                'question' => $item->question,
                'type' => $item->type->value,
                'yourAnswer' => $item->yourAnswer,
                'correctLabel' => $item->correctLabel,
                'wasCorrect' => $item->wasCorrect,
                'explanation' => $item->explanation,
            ], $result->review),
            'certificate' => $result->certificate === null ? null : [
                'code' => $result->certificate->code,
                'url' => route('certificates.show', ['code' => $result->certificate->code]),
            ],
        ];
    }
}
