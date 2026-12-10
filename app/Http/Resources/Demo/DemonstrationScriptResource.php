<?php

declare(strict_types=1);

namespace App\Http\Resources\Demo;

use App\Services\AI\Actions\TutorAction;
use App\Services\Demo\DemonstrationScript;
use App\Services\Demo\DemonstrationStep;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrors `DemonstrationScript` in resources/js/anatomy/commands/demonstration.ts
 * (program §4.9), keys in the contract example's order. Keys whose value is null are omitted, and so is an empty
 * action list; actions use TutorAction's flat wire shape `{type, ...params}`.
 *
 * @property DemonstrationScript $resource
 */
final class DemonstrationScriptResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $script = $this->resource;

        return array_filter([
            'title' => $script->title,
            'pathwaySlug' => $script->pathwaySlug,
            'steps' => array_map(self::step(...), $script->steps),
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    private static function step(DemonstrationStep $step): array
    {
        return array_filter([
            'kind' => $step->kind->value,
            'text' => $step->text,
            'organSlug' => $step->organSlug,
            'actions' => $step->actions === []
                ? null
                : array_map(static fn (TutorAction $action): array => $action->toArray(), $step->actions),
            'predictionSlug' => $step->predictionSlug,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
