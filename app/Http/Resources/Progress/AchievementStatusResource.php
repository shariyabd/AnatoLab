<?php

declare(strict_types=1);

namespace App\Http\Resources\Progress;

use App\Http\Resources\Concerns\TranslatesContent;
use App\Services\Progress\AchievementStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One badge in the catalogue, earned or locked, with progress (handover 18).
 *
 * Still no `criteria`: progress travels as "current of target" — the same
 * numbers the badge's own description already states ("Studied seven days in
 * a row") — and never as the JSON rule the server evaluates
 * (App\Http\Resources\Progress\AchievementResource).
 *
 * @property-read AchievementStatus $resource
 */
final class AchievementStatusResource extends JsonResource
{
    use TranslatesContent;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        $status = $this->resource;
        $target = $status->target;

        return [
            'slug' => $status->achievement->slug,
            'name' => $status->achievement->translated('name'),
            'description' => $status->achievement->translated('description'),
            'icon' => $status->achievement->icon,
            'earned' => $status->earned(),
            'earnedAt' => $status->earnedAt?->toIso8601String(),
            'progress' => $target === null ? null : [
                'current' => (int) floor(min($status->current, $target)),
                'target' => (int) ceil($target),
                'percent' => $status->percent(),
            ],
        ];
    }
}
