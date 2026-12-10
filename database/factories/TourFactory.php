<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Organ;
use App\Models\Tour;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tour>
 */
final class TourFactory extends Factory
{
    protected $model = Tour::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('###'),
            'organ_id' => Organ::factory(),
            'title' => Str::title($title),
            'summary' => fake()->sentence(),
            'aliases' => null,
            // Draft by default, like organs and pathways.
            'is_published' => false,
            'position' => 0,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_published' => true,
        ]);
    }
}
