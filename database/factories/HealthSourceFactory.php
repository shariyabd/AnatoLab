<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\HealthSourceType;
use App\Models\HealthSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Test fixtures only — the real register is seeded from cited data files.
 *
 * @extends Factory<HealthSource>
 */
final class HealthSourceFactory extends Factory
{
    protected $model = HealthSource::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => 'source-'.fake()->unique()->numerify('#####'),
            'title' => fake()->sentence(4),
            'publisher' => fake()->company(),
            'url' => 'https://example.org/'.fake()->slug(),
            'source_type' => HealthSourceType::PublicHealthOrg,
            'trust_tier' => 1,
            'accessed_at' => '2026-12-01',
            'licence_note' => null,
        ];
    }
}
