<?php

declare(strict_types=1);

use App\Services\Health\HealthContentService;

/*
| Handover 36: an emergency number is shown only when a human verified it.
*/

function emergencyService(array $numbers): HealthContentService
{
    config(['health.emergency_numbers' => $numbers]);
    app()->forgetInstance(HealthContentService::class);

    return app(HealthContentService::class);
}

it('ships no verified emergency numbers', function (): void {
    $config = (string) file_get_contents(config_path('health.php'));

    expect($config)->not->toMatch("/verified_at' => '/")
        ->and($config)->not->toMatch("/verified_by' => '/");

    foreach ((array) require config_path('health.php') as $key => $value) {
        if ($key === 'emergency_numbers') {
            expect($value)->toBe([]);
        }
    }
});

it('returns no number and the generic label for an unverified entry', function (): void {
    $contact = emergencyService([
        'XX' => ['number' => '000', 'label' => 'Test', 'verified_at' => null, 'verified_by' => null],
    ])->emergencyContact('xx', 'en');

    expect($contact->number)->toBeNull()
        ->and($contact->verified)->toBeFalse()
        ->and($contact->label)->toBe('Contact your local emergency services.');
});

it('returns the generic label for an unknown or missing region', function (?string $region): void {
    $contact = emergencyService([])->emergencyContact($region, 'bn');

    expect($contact->number)->toBeNull()
        ->and($contact->verified)->toBeFalse()
        ->and($contact->label)->toBe('আপনার এলাকার জরুরি সেবায় যোগাযোগ করুন।');
})->with([null, 'ZZ', '']);

it('needs both verified_at and verified_by', function (): void {
    $contact = emergencyService([
        'XX' => ['number' => '000', 'label' => 'Test', 'verified_at' => '2026-12-01', 'verified_by' => null],
    ])->emergencyContact('XX', 'en');

    expect($contact->number)->toBeNull();
});

it('returns a human-verified number', function (): void {
    $contact = emergencyService([
        'XX' => ['number' => '000', 'label' => 'Test service', 'verified_at' => '2026-12-01', 'verified_by' => 'Test reviewer'],
    ])->emergencyContact('xx', 'en');

    expect($contact->toArray())->toBe(['number' => '000', 'label' => 'Test service', 'verified' => true]);
});
