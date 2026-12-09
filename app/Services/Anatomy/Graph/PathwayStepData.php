<?php

declare(strict_types=1);

namespace App\Services\Anatomy\Graph;

/**
 * One visible step of a pathway, already in the requested locale.
 * `structureId` is null for a whole-organ step.
 */
final readonly class PathwayStepData
{
    public function __construct(
        public int $position,
        public ?string $structureId,
        public string $organSlug,
        public string $name,
        public ?string $caption,
        public ?string $edgeLabel,
    ) {}
}
