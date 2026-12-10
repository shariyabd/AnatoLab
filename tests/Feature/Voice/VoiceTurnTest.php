<?php

declare(strict_types=1);

use App\Enums\LearningEventType;
use App\Models\LearningEvent;
use App\Models\User;

it('records one voice_turn per spoken question, with its mode and locale', function (): void {
    $user = User::factory()->create(['locale' => 'bn']);

    $this->actingAs($user)
        ->postJson(route('api.v1.voice.turns.store'), ['mode' => 'continuous'])
        ->assertNoContent();

    $event = LearningEvent::query()->where('event_type', LearningEventType::VoiceTurn)->sole();

    expect($event->user_id)->toBe($user->id)
        ->and($event->payload)->toMatchArray(['mode' => 'continuous']);
});

it('works in browser mode, where no audio reaches the server', function (): void {
    config()->set('voice.provider', 'browser');

    $this->actingAs(User::factory()->create())
        ->postJson(route('api.v1.voice.turns.store'), ['mode' => 'hold'])
        ->assertNoContent();

    expect(LearningEvent::query()->where('event_type', LearningEventType::VoiceTurn)->count())->toBe(1);
});

it('rejects an unknown mode', function (): void {
    $this->actingAs(User::factory()->create())
        ->postJson(route('api.v1.voice.turns.store'), ['mode' => 'telepathy'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('mode');

    expect(LearningEvent::query()->count())->toBe(0);
});

it('is not accepted from the client events endpoint', function (): void {
    expect(LearningEventType::VoiceTurn->isClientReportable())->toBeFalse();
});

it('has an activity line in both languages', function (): void {
    expect(trans('progress.activity.one.voice_turn', [], 'en'))->toBe('Asked the tutor by voice')
        ->and(trans('progress.activity.one.voice_turn', [], 'bn'))->toBe('টিউটরকে কণ্ঠে প্রশ্ন করেছেন');
});

it('requires a signed-in user', function (): void {
    $this->postJson(route('api.v1.voice.turns.store'), ['mode' => 'toggle'])->assertUnauthorized();
});
