<?php

declare(strict_types=1);

namespace App\Services\Demo;

/**
 * A pathway that can be demonstrated on the organ on stage.
 */
final readonly class ShowMeOption
{
    public function __construct(
        public string $pathwaySlug,
        public string $title,
        public int $onStageSteps,
    ) {}
}
