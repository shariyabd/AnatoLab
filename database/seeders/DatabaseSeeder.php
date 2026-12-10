<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder registry.
 *
 * OWNED BY HANDOVER 01, but APPEND-ONLY for everyone else: each feature writes
 * its own <Feature>Seeder class and adds exactly one line to the list below
 * (docs/feature-plan.md §7.2). That one line is the smallest possible merge
 * conflict; sharing a seeder body would be the largest.
 *
 * Order matters — a seeder may depend on rows an earlier one created. Add
 * yours after everything it needs and never reorder someone else's line.
 *
 * Every seeder must be idempotent: `db:seed` twice produces the same database,
 * not doubled rows. Use updateOrCreate / firstOrCreate, never plain create()
 * for reference data (docs/engineering.md §6).
 */
final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PlatformSeeder::class,

            AnatomySeeder::class,
            BodyTaxonomySeeder::class,

            // Handover 17 Branch B. After the organs and their structures
            // exist, and a no-op until a manifest row carries `structureNodes`.
            MeshIdentitySeeder::class,

            // Handover 18 W1-CONTENT. After AnatomySeeder, which resets
            // thumbnail_path on every run.
            OrganEditorialSeeder::class,

            LessonSeeder::class,
            OrganLessonSeeder::class,
            // Handover 18 W2-PAGES-B. After both lesson seeders: backs
            // LessonSeeder's original knowledge checks with graded MCQs.
            LessonCheckpointSeeder::class,
            AssessmentSeeder::class,
            QuestionBankSeeder::class,
            MissionSeeder::class,
            OrganMissionSeeder::class,
            AchievementSeeder::class,
            // Handover 18 W2-PROGRESS, then the integration lane's exam badges.
            ExtendedAchievementSeeder::class,
            ExamAchievementSeeder::class,
            KnowledgeCorpusSeeder::class,
            SimulationSeeder::class,

            // Handover 19 A5: body stories, conditions, new BodyParts3D organs
            // and every Bangla translation. After all content it translates,
            // before the demo seeders so new organs get demo history.
            BodyContentSeeder::class,
            AnatomyPathwaySeeder::class,
            StructureRelationExtensionSeeder::class,
            HealthContentSeeder::class,
            StructureModeTextSeeder::class,
            // Handover 31. Needs organs, structures, pathways and the question bank.
            TourSeeder::class,

            // Handover 14. Last on purpose: it asserts that every row PRD §44
            // walks over was produced by the seeders above, then adds the
            // knowledge corpus the demo's cited answer is retrieved from.
            DemoSeeder::class,

            // Handover 18 wave 3. After DemoSeeder: gives the demo student
            // five weeks of history through the real services, and adds the
            // empty new@anatolab.test account for onboarding.
            ShowcaseDemoSeeder::class,

            // Handover 44. After DemoSeeder: a demo teacher with one class and
            // the demo student enrolled.
            ClassroomDemoSeeder::class,
        ]);
    }
}
