<?php

declare(strict_types=1);

use App\Models\HealthSource;
use App\Models\HealthStatement;
use App\Models\RedFlag;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/*
| Handover 36: the health policies, asked directly — no route, no middleware.
*/

it('grants every health ability to an admin and none to a student', function (string $ability, string $class, bool $withModel): void {
    $admin = User::factory()->admin()->make();
    $student = User::factory()->make();
    $subject = $withModel ? new $class : $class;

    expect(Gate::forUser($admin)->allows($ability, $subject))->toBeTrue()
        ->and(Gate::forUser($student)->allows($ability, $subject))->toBeFalse();
})->with([
    ['viewAny', HealthStatement::class, false],
    ['view', HealthStatement::class, true],
    ['update', HealthStatement::class, true],
    ['submit', HealthStatement::class, true],
    ['approve', HealthStatement::class, true],
    ['reject', HealthStatement::class, true],
    ['retire', HealthStatement::class, true],
    ['viewAny', HealthSource::class, false],
    ['create', HealthSource::class, false],
    ['update', HealthSource::class, true],
    ['viewAny', RedFlag::class, false],
    ['update', RedFlag::class, true],
    ['approve', RedFlag::class, true],
]);
