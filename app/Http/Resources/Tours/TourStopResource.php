<?php

declare(strict_types=1);

namespace App\Http\Resources\Tours;

use App\Enums\TourStopKind;
use App\Http\Resources\Demo\DemonstrationScriptResource;
use App\Services\Health\HealthStatementView;
use App\Services\Tours\TourStopView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrors `TourStopDto` in resources/js/types/tours.ts (handover 31).
 *
 * `script` reuses handover 30's DemonstrationScriptResource. `statements`
 * appears only on an available health stop, each with its source; an
 * unavailable health stop has no `statements` key at all. `questionCount`
 * appears only on the assessment stop.
 *
 * @property TourStopView $resource
 */
final class TourStopResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $stop = $this->resource;

        $data = [
            'key' => $stop->key,
            'kind' => $stop->kind->value,
            'title' => $stop->title,
            'estimatedSeconds' => $stop->estimatedSeconds,
            'available' => $stop->available,
            'script' => $stop->script === null ? null : (new DemonstrationScriptResource($stop->script))->toArray($request),
        ];

        if ($stop->kind === TourStopKind::Health && $stop->statements !== null) {
            $data['statements'] = array_map(static fn (HealthStatementView $statement): array => [
                'id' => $statement->id,
                'body' => $statement->body,
                'source' => [
                    'title' => $statement->source->title,
                    'publisher' => $statement->source->publisher,
                    'url' => $statement->source->url,
                ],
            ], $stop->statements);
        }

        if ($stop->kind === TourStopKind::Assessment) {
            $data['questionCount'] = $stop->questionCount ?? 0;
        }

        return $data;
    }
}
