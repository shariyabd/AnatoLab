<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AchievementCriterion;
use App\Models\Achievement;
use Illuminate\Database\Seeder;

/**
 * Handover 18's badges, on top of AchievementSeeder's six.
 *
 * A second seeder rather than edits to the first so the original catalogue
 * keeps its own tests and history. Idempotent by slug like AchievementSeeder:
 * re-seeding corrects a criterion without orphaning badges already earned.
 *
 * Exam-related badges are added later by the integration lane; nothing here
 * references assessment sessions.
 */
final class ExtendedAchievementSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::badges() as $badge) {
            Achievement::query()->updateOrCreate(['slug' => $badge['slug']], $badge);
        }
    }

    /**
     * @return list<array{slug: string, name: string, description: string, icon: string, criteria: array<string, mixed>}>
     */
    public static function badges(): array
    {
        return [
            [
                'slug' => 'first-look',
                'name' => 'First Look',
                'description' => 'Explored your first structure in the 3D viewer.',
                'icon' => 'eye',
                'criteria' => [
                    'type' => AchievementCriterion::StructuresExplored->value,
                    'count' => 1,
                ],
            ],
            [
                'slug' => 'cartographer',
                'name' => 'Cartographer',
                'description' => 'Opened every published organ at least once.',
                'icon' => 'compass',
                'criteria' => [
                    'type' => AchievementCriterion::AllOrgansExplored->value,
                ],
            ],
            [
                'slug' => 'flash-fluent',
                'name' => 'Flash Fluent',
                'description' => 'Reviewed fifty flashcards.',
                'icon' => 'cards',
                'criteria' => [
                    'type' => AchievementCriterion::FlashcardReviews->value,
                    'count' => 50,
                ],
            ],
            [
                'slug' => 'week-warrior',
                'name' => 'Week Warrior',
                'description' => 'Studied seven days in a row.',
                'icon' => 'flame',
                'criteria' => [
                    'type' => AchievementCriterion::StreakDays->value,
                    'days' => 7,
                ],
            ],
            [
                'slug' => 'scholar',
                'name' => 'Scholar',
                'description' => 'Finished five lessons.',
                'icon' => 'graduation-cap',
                'criteria' => [
                    'type' => AchievementCriterion::LessonsCompleted->value,
                    'count' => 5,
                ],
            ],
        ];
    }
}
