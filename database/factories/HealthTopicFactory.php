<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\HealthTopicType;
use App\Models\HealthTopic;
use App\Models\Organ;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends Factory<HealthTopic>
 */
final class HealthTopicFactory extends Factory
{
    protected $model = HealthTopic::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject_type' => HealthTopic::SUBJECT_ORGAN,
            'subject_id' => Organ::factory(),
            'topic' => HealthTopicType::HealthyHabits,
            'position' => 0,
        ];
    }

    public function about(Model $subject): static
    {
        return $this->state(fn (array $attributes): array => [
            'subject_type' => HealthTopic::subjectTypeFor($subject),
            'subject_id' => $subject->getKey(),
        ]);
    }

    public function topic(HealthTopicType $topic): static
    {
        return $this->state(fn (array $attributes): array => ['topic' => $topic]);
    }
}
