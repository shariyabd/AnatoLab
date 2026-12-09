<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ReviewStatus;
use App\Models\HealthSource;
use App\Models\RedFlag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Test fixtures only. Text is placeholder, never a health claim.
 *
 * @extends Factory<RedFlag>
 */
final class RedFlagFactory extends Factory
{
    protected $model = RedFlag::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => 'flag-'.fake()->unique()->numerify('#####'),
            'body_system_id' => null,
            'label' => 'Fixture flag '.fake()->unique()->numerify('###'),
            'description' => 'Fixture description',
            'action_text' => 'Fixture action',
            'health_source_id' => HealthSource::factory(),
            'review_status' => ReviewStatus::Draft,
            'regions' => null,
            'position' => 0,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => ['review_status' => ReviewStatus::Approved]);
    }
}
