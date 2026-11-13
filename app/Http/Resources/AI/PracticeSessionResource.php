<?php

declare(strict_types=1);

namespace App\Http\Resources\AI;

use App\Services\AI\Practice\PracticeSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * `{sessionId, generated, source}` — handover 18 C3.
 *
 * Deliberately minimal: the client opens the session through the C2 endpoints
 * (GET /api/v1/assessments/{id} or /exams/{id}), which already strip keys.
 *
 * @property-read PracticeSession $resource
 */
final class PracticeSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'sessionId' => $this->resource->session->uuid,
            'generated' => $this->resource->generated,
            'source' => $this->resource->source,
        ];
    }
}
