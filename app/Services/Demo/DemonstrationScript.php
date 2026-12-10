<?php

declare(strict_types=1);

namespace App\Services\Demo;

/**
 * A deterministic "Show me" demonstration (handover 30, program §4.9).
 *
 * Built server-side from published pathways or structures, never written by
 * a language model. Handovers 31 and 32 play the same shape.
 */
final readonly class DemonstrationScript
{
    /**
     * @param  list<DemonstrationStep>  $steps
     */
    public function __construct(
        public string $title,
        public ?string $pathwaySlug,
        public array $steps,
    ) {}
}
