<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AchievementCriterion;
use App\Models\Achievement;
use Illuminate\Database\Seeder;

/**
 * Handover 18's exam badges (W2-INTEGRATE), on top of AchievementSeeder and
 * ExtendedAchievementSeeder.
 *
 * Each is a threshold over rows only the server writes: the verdict and score
 * columns AssessmentSessionService fills when it grades a paper, and the
 * certificates it issues. Idempotent by slug.
 */
final class ExamAchievementSeeder extends Seeder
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
                'slug' => 'exam-ready',
                'name' => 'Exam Ready',
                'description' => 'Passed your first exam.',
                'icon' => 'graduation-cap',
                'criteria' => [
                    'type' => AchievementCriterion::ExamsPassed->value,
                    'count' => 1,
                ],
            ],
            [
                'slug' => 'perfect-score',
                'name' => 'Perfect Score',
                'description' => 'Answered every question in an exam correctly.',
                'icon' => 'star',
                'criteria' => [
                    'type' => AchievementCriterion::PerfectExams->value,
                    'count' => 1,
                ],
            ],
            [
                'slug' => 'certified',
                'name' => 'Certified',
                'description' => 'Earned your first certificate.',
                'icon' => 'award',
                'criteria' => [
                    'type' => AchievementCriterion::CertificatesEarned->value,
                    'count' => 1,
                ],
            ],
        ];
    }
}
