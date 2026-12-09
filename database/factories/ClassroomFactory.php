<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Classroom>
 */
final class ClassroomFactory extends Factory
{
    protected $model = Classroom::class;

    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teacher_id' => User::factory()->state(['role' => UserRole::Teacher]),
            'name' => 'Class '.fake()->unique()->numerify('###'),
            'description' => null,
            'join_code' => fake()->unique()->regexify('['.self::ALPHABET.']{8}'),
            'join_enabled' => true,
            'archived_at' => null,
        ];
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => ['archived_at' => now()]);
    }
}
