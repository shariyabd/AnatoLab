<?php

declare(strict_types=1);

namespace Tests\Feature\Demo\ShowMe;

use App\Models\AnatomicalStructure;
use App\Models\Organ;
use Database\Seeders\AnatomyPathwaySeeder;
use Database\Seeders\AnatomySeeder;
use Database\Seeders\AssessmentSeeder;
use Database\Seeders\BodyContentSeeder;
use Database\Seeders\BodyTaxonomySeeder;
use Database\Seeders\LessonCheckpointSeeder;
use Database\Seeders\LessonSeeder;
use Database\Seeders\MeshIdentitySeeder;
use Database\Seeders\MissionSeeder;
use Database\Seeders\OrganEditorialSeeder;
use Database\Seeders\OrganLessonSeeder;
use Database\Seeders\OrganMissionSeeder;
use Database\Seeders\PlatformSeeder;
use Database\Seeders\QuestionBankSeeder;
use Database\Seeders\SimulationSeeder;
use Database\Seeders\StructureModeTextSeeder;
use Illuminate\Foundation\Testing\TestCase;

/**
 * Handover 30 test fixtures: the real organs, structures, Bangla content and
 * the six seeded pathways, as DatabaseSeeder orders them.
 */
final class ShowMeContent
{
    public static function seed(TestCase $test): void
    {
        $test->seed([
            PlatformSeeder::class,
            AnatomySeeder::class,
            BodyTaxonomySeeder::class,
            MeshIdentitySeeder::class,
            OrganEditorialSeeder::class,
            LessonSeeder::class,
            OrganLessonSeeder::class,
            LessonCheckpointSeeder::class,
            AssessmentSeeder::class,
            QuestionBankSeeder::class,
            MissionSeeder::class,
            OrganMissionSeeder::class,
            SimulationSeeder::class,
            BodyContentSeeder::class,
            StructureModeTextSeeder::class,
            AnatomyPathwaySeeder::class,
        ]);
    }

    public static function organ(string $slug): Organ
    {
        return Organ::query()->where('slug', $slug)->sole();
    }

    public static function structureId(string $organ, string $slug): string
    {
        return (string) AnatomicalStructure::query()
            ->where('organ_id', self::organ($organ)->id)
            ->where('slug', $slug)
            ->sole()
            ->getKey();
    }
}
