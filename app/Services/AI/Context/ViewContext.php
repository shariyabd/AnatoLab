<?php

declare(strict_types=1);

namespace App\Services\AI\Context;

/**
 * What the student's 3D view looked like when they asked (handover 22).
 *
 * Reported by the browser and validated by the tutor FormRequests: only
 * closed vocabularies and booleans, so nothing in here is free text a student
 * could use to steer the prompt.
 */
final readonly class ViewContext
{
    /**
     * @param  string|null  $nearestPreset  the camera preset closest to the current view
     * @param  string  $layer  solid|wireframe|section
     */
    public function __construct(
        public ?string $nearestPreset,
        public bool $isolated,
        public string $layer,
        public bool $crossSection,
    ) {}

    /**
     * @param  array<mixed>  $validated  the `view` object, already validated
     */
    public static function fromValidated(array $validated): self
    {
        $preset = $validated['nearest_preset'] ?? null;
        $layer = $validated['layer'] ?? 'solid';

        return new self(
            nearestPreset: is_string($preset) && $preset !== '' ? $preset : null,
            isolated: (bool) ($validated['isolated'] ?? false),
            layer: is_string($layer) ? $layer : 'solid',
            crossSection: (bool) ($validated['cross_section'] ?? false),
        );
    }
}
