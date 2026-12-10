<?php

declare(strict_types=1);

use App\Models\HealthStatement;
use Database\Seeders\DatabaseSeeder;
use Tests\Feature\Tours\TourContent;

/*
| Handover 31, phase 2: the tour as the full DatabaseSeeder leaves it.
*/

it('leaves the heart tour with seven stops and four questions after the full seed, and no approved health text', function (): void {
    $this->seed(DatabaseSeeder::class);

    $tour = TourContent::heartTour();

    expect($tour->stops->pluck('key')->all())
        ->toBe(['chambers', 'valves', 'vessels', 'blood-flow', 'function', 'health', 'check'])
        ->and($tour->questions)->toHaveCount(4)
        ->and(HealthStatement::query()->where('review_status', 'approved')->count())->toBe(0);
});
