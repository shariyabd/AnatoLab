<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\HealthAgeBand;
use App\Enums\ReviewStatus;
use App\Models\HealthSource;
use App\Models\HealthStatement;
use App\Models\HealthTopic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Test fixtures only. Bodies are placeholder text, never health claims.
 *
 * @extends Factory<HealthStatement>
 */
final class HealthStatementFactory extends Factory
{
    protected $model = HealthStatement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => 'statement-'.fake()->unique()->numerify('#####'),
            'health_topic_id' => HealthTopic::factory(),
            'body' => 'Fixture statement '.fake()->unique()->numerify('#####'),
            'nutrition_role' => null,
            'age_band' => HealthAgeBand::All,
            'regions' => null,
            'health_source_id' => HealthSource::factory(),
            'evidence_reference' => 'section 1',
            'content_version' => 1,
            'review_status' => ReviewStatus::Draft,
            'position' => 0,
        ];
    }

    public function inStatus(ReviewStatus $status): static
    {
        return $this->state(fn (array $attributes): array => ['review_status' => $status]);
    }

    /**
     * An approved fixture, as a human reviewer would leave it.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'review_status' => ReviewStatus::Approved,
            'reviewed_at' => now(),
            'reviewed_by' => User::factory()->admin(),
            'review_notes' => 'Fixture review',
        ]);
    }

    public function forBand(HealthAgeBand $band): static
    {
        return $this->state(fn (array $attributes): array => ['age_band' => $band]);
    }
}
