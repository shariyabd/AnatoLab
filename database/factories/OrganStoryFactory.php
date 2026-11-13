<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Organ;
use App\Models\OrganStory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganStory>
 */
final class OrganStoryFactory extends Factory
{
    protected $model = OrganStory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organ_id' => Organ::factory(),
            'how_it_works' => fake()->paragraph(),
            'needs' => [
                ['icon' => 'droplet', 'title' => 'Water', 'detail' => fake()->sentence()],
                ['icon' => 'apple', 'title' => 'Regular meals', 'detail' => fake()->sentence()],
            ],
            'harms' => [
                ['icon' => 'flame', 'title' => 'Smoking', 'detail' => fake()->sentence()],
            ],
            'communication' => [
                ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => fake()->sentence()],
            ],
            'narration' => fake()->paragraph(),
            'daily_numbers' => [
                ['label' => 'Per day', 'value' => 'About 2 litres'],
            ],
        ];
    }
}
