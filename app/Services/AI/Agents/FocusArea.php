<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

/**
 * One weak area in a study plan (handover 18 C3 `focusAreas[]`).
 */
final readonly class FocusArea
{
    /**
     * @param  int|null  $structureId  null when the focus is a whole organ
     * @param  int  $masteryPercent  0-100, from learning_mastery
     */
    public function __construct(
        public string $organSlug,
        public ?int $structureId,
        public string $name,
        public string $reason,
        public int $masteryPercent,
    ) {}
}
