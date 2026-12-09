<?php

declare(strict_types=1);

use App\Enums\EducationLevel;
use App\Enums\LearningMode;
use App\Enums\NarratorPersona;
use App\Models\User;
use App\Services\Learning\LearningModeResolver;

it('resolves a user without an explicit mode from the education level', function (EducationLevel $level, LearningMode $expected, int $difficulty): void {
    $user = User::factory()->make(['education_level' => $level, 'learning_mode' => null]);
    $resolver = new LearningModeResolver;

    expect($resolver->for($user))->toBe($expected)
        ->and($resolver->defaultDifficulty($user))->toBe($difficulty);
})->with([
    'middle school' => [EducationLevel::MiddleSchool, LearningMode::Explorer, 1],
    'high school' => [EducationLevel::HighSchool, LearningMode::Student, 2],
    'advanced' => [EducationLevel::Advanced, LearningMode::Advanced, 3],
]);

it('lets the explicit column win over the education level', function (EducationLevel $level, LearningMode $chosen): void {
    $user = User::factory()->make(['education_level' => $level, 'learning_mode' => $chosen]);

    expect((new LearningModeResolver)->for($user))->toBe($chosen);
})->with([
    [EducationLevel::MiddleSchool, LearningMode::Advanced],
    [EducationLevel::Advanced, LearningMode::Explorer],
    [EducationLevel::HighSchool, LearningMode::Explorer],
]);

it('persists and casts the new columns', function (): void {
    $user = User::factory()->create(['learning_mode' => 'advanced', 'narrator' => 'professor']);

    $fresh = $user->fresh();

    expect($fresh?->learning_mode)->toBe(LearningMode::Advanced)
        ->and($fresh?->narrator)->toBe(NarratorPersona::Professor);
});

it('shares student and no narrator for a guest', function (): void {
    expect((new LearningModeResolver)->sharedProp(null))->toBe(['mode' => 'student', 'narrator' => 'none']);
});
