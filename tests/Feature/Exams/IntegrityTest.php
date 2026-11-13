<?php

declare(strict_types=1);

use App\Models\ExamIntegrityEvent;
use App\Models\User;
use Tests\Support\ExamFixture;

/*
| The integrity log: consent-based proctor events, throttled, summarised on
| the result, never changing a score.
*/

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
    ExamFixture::organ('heart', mcq: 5, spatial: 0, short: 0);
});

function startProctored(object $test, bool $proctored = true): string
{
    return $test->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => 'exam',
        'timed' => true,
        'proctored' => $proctored,
    ]))->json('data.id');
}

it('records an event with 204', function (): void {
    $id = startProctored($this);

    $this->postJson("/api/v1/assessments/{$id}/integrity", [
        'type' => 'copy_attempt',
        'detail' => ['length' => 12, 'nested' => ['dropped' => true]],
    ])->assertNoContent();

    $event = ExamIntegrityEvent::query()->sole();

    expect($event->type->value)->toBe('copy_attempt')
        ->and($event->detail)->toBe(['length' => 12]);
});

it('rejects an unknown type', function (): void {
    $id = startProctored($this);

    $this->postJson("/api/v1/assessments/{$id}/integrity", ['type' => 'sneezed'])
        ->assertJsonValidationErrors('type');
});

it('drops a repeat of the same type inside the dedupe window', function (): void {
    $id = startProctored($this);

    $this->postJson("/api/v1/assessments/{$id}/integrity", ['type' => 'window_blur'])->assertNoContent();
    $this->postJson("/api/v1/assessments/{$id}/integrity", ['type' => 'window_blur'])->assertNoContent();
    $this->postJson("/api/v1/assessments/{$id}/integrity", ['type' => 'tab_hidden'])->assertNoContent();

    expect(ExamIntegrityEvent::query()->count())->toBe(2);

    $this->travel(3)->seconds();
    $this->postJson("/api/v1/assessments/{$id}/integrity", ['type' => 'window_blur'])->assertNoContent();

    expect(ExamIntegrityEvent::query()->count())->toBe(3);
});

it('flags a session at three focus-loss events', function (): void {
    $id = startProctored($this, proctored: false);

    foreach (['tab_hidden', 'window_blur'] as $type) {
        $this->postJson("/api/v1/assessments/{$id}/integrity", ['type' => $type]);
    }

    $this->travel(3)->seconds();
    $this->postJson("/api/v1/assessments/{$id}/integrity", ['type' => 'tab_hidden']);

    $this->postJson("/api/v1/assessments/{$id}/submit")
        ->assertOk()
        ->assertJsonPath('data.integrity.eventCount', 3)
        ->assertJsonPath('data.integrity.byType.tab_hidden', 2)
        ->assertJsonPath('data.integrity.byType.window_blur', 1)
        ->assertJsonPath('data.integrity.flagged', true)
        // Advisory only: the score is untouched.
        ->assertJsonPath('data.score', 0);
});

it('does not flag two focus-loss events', function (): void {
    $id = startProctored($this, proctored: false);

    $this->postJson("/api/v1/assessments/{$id}/integrity", ['type' => 'tab_hidden']);
    $this->postJson("/api/v1/assessments/{$id}/integrity", ['type' => 'window_blur']);

    $this->postJson("/api/v1/assessments/{$id}/submit")->assertJsonPath('data.integrity.flagged', false);
});

it('flags any fullscreen exit in a proctored session only', function (bool $proctored): void {
    $id = startProctored($this, proctored: $proctored);

    $this->postJson("/api/v1/assessments/{$id}/integrity", ['type' => 'fullscreen_exit']);

    $this->postJson("/api/v1/assessments/{$id}/submit")->assertJsonPath('data.integrity.flagged', $proctored);
})->with(['proctored' => true, 'unproctored' => false]);

it('ignores events once the session is finished', function (): void {
    $id = startProctored($this);
    $this->postJson("/api/v1/assessments/{$id}/submit")->assertOk();

    $this->postJson("/api/v1/assessments/{$id}/integrity", ['type' => 'tab_hidden'])->assertNoContent();

    expect(ExamIntegrityEvent::query()->count())->toBe(0);
});
