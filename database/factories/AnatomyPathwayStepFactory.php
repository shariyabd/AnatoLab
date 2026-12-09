<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AnatomicalStructure;
use App\Models\AnatomyPathway;
use App\Models\AnatomyPathwayStep;
use App\Models\Organ;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnatomyPathwayStep>
 */
final class AnatomyPathwayStepFactory extends Factory
{
    protected $model = AnatomyPathwayStep::class;

    /**
     * A whole-organ step by default; `forStructure()` pins one structure and
     * its organ together, so the structure ∈ organ invariant holds.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pathway_id' => AnatomyPathway::factory(),
            'position' => fake()->unique()->numberBetween(1, 30_000),
            'structure_id' => null,
            'organ_id' => Organ::factory(),
            'caption' => fake()->sentence(),
            'edge_label' => null,
        ];
    }

    public function forStructure(AnatomicalStructure $structure): static
    {
        return $this->state(fn (array $attributes): array => [
            'structure_id' => $structure->getKey(),
            'organ_id' => $structure->organ_id,
        ]);
    }
}
