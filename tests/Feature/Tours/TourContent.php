<?php

declare(strict_types=1);

namespace Tests\Feature\Tours;

use App\Models\Organ;
use App\Models\Tour;
use Database\Seeders\HealthContentSeeder;
use Database\Seeders\TourSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Tests\Feature\Demo\ShowMe\ShowMeContent;

/**
 * Handover 31 test fixtures: handover 30's content (organs, structures,
 * Bangla, question bank, pathways), the health skeletons, then the tours.
 */
final class TourContent
{
    public const HEART_TOUR = 'heart-in-five-minutes';

    public static function seed(TestCase $test): void
    {
        ShowMeContent::seed($test);
        $test->seed([HealthContentSeeder::class, TourSeeder::class]);
    }

    public static function organ(string $slug): Organ
    {
        return ShowMeContent::organ($slug);
    }

    public static function heartTour(): Tour
    {
        return Tour::query()->where('slug', self::HEART_TOUR)->sole();
    }
}
