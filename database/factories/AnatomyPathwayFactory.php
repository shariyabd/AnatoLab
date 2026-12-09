<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PathwayKind;
use App\Models\AnatomyPathway;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AnatomyPathway>
 */
final class AnatomyPathwayFactory extends Factory
{
    protected $model = AnatomyPathway::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'name' => Str::title($name),
            'kind' => fake()->randomElement(PathwayKind::cases()),
            'organ_id' => null,
            'body_system_id' => null,
            'description' => fake()->sentence(),
            'aliases' => null,
            // Draft by default, like organs: exposing one must be deliberate.
            'is_published' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_published' => true,
        ]);
    }
}
