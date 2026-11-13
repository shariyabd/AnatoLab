<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AnatomicalStructure;
use App\Models\FlashcardCard;
use App\Models\Organ;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FlashcardCard>
 */
final class FlashcardCardFactory extends Factory
{
    protected $model = FlashcardCard::class;

    /**
     * A brand-new card, due now.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'structure_id' => AnatomicalStructure::factory()->published()->for(Organ::factory()->published()),
            'ease' => 2.5,
            'interval_days' => 0,
            'repetitions' => 0,
            'lapses' => 0,
            'due_at' => now()->subMinute(),
            'last_reviewed_at' => null,
        ];
    }

    public function dueIn(int $days): self
    {
        return $this->state(fn (): array => ['due_at' => now()->addDays($days)]);
    }
}
