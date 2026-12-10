<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\VoicePreference;

it('returns the defaults without writing a row', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson(route('api.v1.voice.preferences.show'))
        ->assertOk()
        ->assertExactJson(['data' => [
            'voiceUri' => null,
            'gender' => null,
            'rate' => 1.0,
            'mode' => 'toggle',
            'autoRead' => false,
        ]]);

    expect(VoicePreference::query()->count())->toBe(0);
});

it('round-trips every preference', function (): void {
    $user = User::factory()->create();
    $payload = [
        'voiceUri' => 'Google বাংলা',
        'gender' => 'female',
        'rate' => 1.15,
        'mode' => 'continuous',
        'autoRead' => true,
    ];

    $this->actingAs($user)
        ->putJson(route('api.v1.voice.preferences.update'), $payload)
        ->assertOk()
        ->assertExactJson(['data' => $payload]);

    $this->actingAs($user)
        ->getJson(route('api.v1.voice.preferences.show'))
        ->assertOk()
        ->assertExactJson(['data' => $payload]);

    $row = VoicePreference::query()->where('user_id', $user->id)->sole();
    expect($row->rate)->toBe('1.15')
        ->and($row->auto_read)->toBeTrue();
});

it('updates only the keys sent', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user)->putJson(route('api.v1.voice.preferences.update'), ['mode' => 'hold', 'gender' => 'male'])->assertOk();

    $this->actingAs($user)
        ->putJson(route('api.v1.voice.preferences.update'), ['rate' => 0.75])
        ->assertOk()
        ->assertJsonPath('data.mode', 'hold')
        ->assertJsonPath('data.gender', 'male')
        ->assertJsonPath('data.rate', 0.75);

    expect(VoicePreference::query()->count())->toBe(1);
});

it('rejects out-of-range values with 422', function (array $payload, string $field): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->putJson(route('api.v1.voice.preferences.update'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(VoicePreference::query()->count())->toBe(0);
})->with([
    'rate too slow' => [['rate' => 0.5], 'rate'],
    'rate too fast' => [['rate' => 1.3], 'rate'],
    'unknown mode' => [['mode' => 'always'], 'mode'],
    'unknown gender' => [['gender' => 'robot'], 'gender'],
    'auto read not a flag' => [['autoRead' => 'yes please'], 'autoRead'],
    'voice uri too long' => [['voiceUri' => str_repeat('v', 256)], 'voiceUri'],
]);

it('keeps each learner\'s preferences to themselves', function (): void {
    $first = User::factory()->create();
    $second = User::factory()->create();

    $this->actingAs($first)->putJson(route('api.v1.voice.preferences.update'), ['mode' => 'hold'])->assertOk();

    $this->actingAs($second)
        ->getJson(route('api.v1.voice.preferences.show'))
        ->assertJsonPath('data.mode', 'toggle');
});

it('deletes preferences with the user', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user)->putJson(route('api.v1.voice.preferences.update'), ['mode' => 'hold'])->assertOk();

    $user->delete();

    expect(VoicePreference::query()->count())->toBe(0);
});

it('requires a signed-in user', function (): void {
    $this->getJson(route('api.v1.voice.preferences.show'))->assertUnauthorized();
    $this->putJson(route('api.v1.voice.preferences.update'), ['mode' => 'hold'])->assertUnauthorized();
});
