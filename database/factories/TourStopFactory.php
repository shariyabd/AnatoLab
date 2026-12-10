<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TourStopKind;
use App\Models\Tour;
use App\Models\TourStop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TourStop>
 */
final class TourStopFactory extends Factory
{
    protected $model = TourStop::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tour_id' => Tour::factory(),
            'position' => fake()->unique()->numberBetween(1, 30000),
            'key' => 'stop-'.fake()->unique()->numerify('#####'),
            'kind' => TourStopKind::Story,
            'title' => fake()->words(2, true),
            'intro' => null,
            'pathway_id' => null,
            'structure_slugs' => null,
            'health_topics' => null,
            'estimated_seconds' => 30,
        ];
    }

    /**
     * @param  list<string>  $slugs
     */
    public function structures(array $slugs): static
    {
        return $this->state(fn (array $attributes): array => [
            'kind' => TourStopKind::Structures,
            'structure_slugs' => $slugs,
        ]);
    }

    /**
     * @param  list<string>  $topics
     */
    public function health(array $topics): static
    {
        return $this->state(fn (array $attributes): array => [
            'kind' => TourStopKind::Health,
            'health_topics' => $topics,
        ]);
    }

    public function assessment(): static
    {
        return $this->state(fn (array $attributes): array => [
            'kind' => TourStopKind::Assessment,
        ]);
    }
}
