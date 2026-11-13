<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ConditionCategory;
use App\Enums\PathologyPreset;
use App\Models\Organ;
use App\Models\OrganCondition;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<OrganCondition>
 */
final class OrganConditionFactory extends Factory
{
    protected $model = OrganCondition::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(2, true));

        return [
            'organ_id' => Organ::factory(),
            'slug' => Str::slug($name),
            'name' => $name,
            'category' => ConditionCategory::Disease,
            'visual_preset' => PathologyPreset::Inflammation,
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => fake()->sentence(),
            'causes' => [fake()->sentence()],
            'signs' => [fake()->sentence()],
            'prevention' => [fake()->sentence()],
            'is_published' => true,
            'position' => 0,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => ['is_published' => false]);
    }
}
