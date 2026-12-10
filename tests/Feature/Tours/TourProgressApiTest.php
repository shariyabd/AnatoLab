<?php

declare(strict_types=1);

use App\Enums\AssessmentMode;
use App\Enums\AssessmentScope;
use App\Enums\AssessmentStatus;
use App\Enums\LearningEventType;
use App\Enums\QuestionStatus;
use App\Models\AssessmentSession;
use App\Models\LearningEvent;
use App\Models\TourProgress;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\Feature\Tours\TourContent;

/*
| Handover 31, phase 4: progress, the closing check, and tour_completed.
*/

beforeEach(function (): void {
    TourContent::seed($this);
    $this->user = User::factory()->create()->refresh();
    $this->tour = TourContent::heartTour();
});

const HEART_TOUR_STOPS = ['chambers', 'valves', 'vessels', 'blood-flow', 'function'];

function putProgress(mixed $test, array $body): Illuminate\Testing\TestResponse
{
    return $test->putJson(route('api.v1.tours.progress', 'heart-in-five-minutes'), $body);
}

function walkStops(mixed $test, array $keys = HEART_TOUR_STOPS): void
{
    foreach ($keys as $key) {
        putProgress($test, ['event' => 'reached', 'stop_key' => $key])->assertOk();
        putProgress($test, ['event' => 'completed', 'stop_key' => $key])->assertOk();
    }
}

function tourCompletions(): int
{
    return LearningEvent::query()->where('event_type', LearningEventType::TourCompleted)->count();
}

it('persists the current stop and completed stops, and 422s an unknown key', function (): void {
    putProgress($this, ['event' => 'start'])->assertUnauthorized();

    $this->actingAs($this->user);

    putProgress($this, ['event' => 'start'])
        ->assertOk()
        ->assertJsonPath('data.status', 'in_progress')
        ->assertJsonPath('data.currentStopKey', 'chambers')
        ->assertJsonPath('data.completedStopKeys', []);

    putProgress($this, ['event' => 'reached', 'stop_key' => 'valves'])
        ->assertOk()
        ->assertJsonPath('data.currentStopKey', 'valves');

    putProgress($this, ['event' => 'completed', 'stop_key' => 'chambers'])->assertOk();
    putProgress($this, ['event' => 'completed', 'stop_key' => 'chambers'])->assertOk();
    putProgress($this, ['event' => 'completed', 'stop_key' => 'valves'])
        ->assertOk()
        ->assertJsonPath('data.completedStopKeys', ['chambers', 'valves']);

    putProgress($this, ['event' => 'reached', 'stop_key' => 'no-such-stop'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('stop_key');
    putProgress($this, ['event' => 'completed'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('stop_key');
    putProgress($this, ['event' => 'teleport', 'stop_key' => 'valves'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('event');
    $this->putJson(route('api.v1.tours.progress', 'no-such-tour'), ['event' => 'start'])->assertNotFound();

    $row = TourProgress::query()->sole();
    expect($row->completed_stop_keys)->toBe(['chambers', 'valves'])
        ->and($row->user_id)->toBe($this->user->id);

    $this->getJson(route('api.v1.tours.show', 'heart-in-five-minutes'))
        ->assertJsonPath('data.progress.status', 'in_progress')
        ->assertJsonPath('data.progress.completedStopKeys', ['chambers', 'valves']);
});

it('starts one practice session over the four questions, reuses it, and carries no answer key', function (): void {
    $this->actingAs($this->user);

    $first = $this->postJson(route('api.v1.tours.assessment', 'heart-in-five-minutes'))
        ->assertOk()
        ->assertJsonPath('data.mode', 'practice')
        ->assertJsonCount(4, 'data.questions');

    expect($first->json())->toCarryNoAnswerKey()
        ->and($first->getContent())->not->toContain('correct_option_id')
        ->and($first->json('data.title'))->toBe('Tour check: The heart in five minutes');

    $second = $this->postJson(route('api.v1.tours.assessment', 'heart-in-five-minutes'))->assertOk();

    expect($second->json('data.id'))->toBe($first->json('data.id'))
        ->and(AssessmentSession::query()->count())->toBe(1)
        ->and(TourProgress::query()->sole()->assessmentSession?->uuid)->toBe($first->json('data.id'));

    $this->getJson(route('api.v1.tours.show', 'heart-in-five-minutes'))
        ->assertJsonPath('data.progress.assessmentSessionId', $first->json('data.id'));
});

it('returns 204 when no question of the set can be served', function (): void {
    $this->tour->questions()->update(['status' => QuestionStatus::Draft]);

    $this->actingAs($this->user)
        ->postJson(route('api.v1.tours.assessment', 'heart-in-five-minutes'))
        ->assertNoContent();

    expect(AssessmentSession::query()->count())->toBe(0);
});

it('completes once, after every available stop and the submitted check, recording tour_completed once', function (): void {
    $this->actingAs($this->user);

    walkStops($this);

    // The health stop is unavailable today and is not required; the check is.
    $this->postJson(route('api.v1.tours.complete', 'heart-in-five-minutes'))
        ->assertStatus(409)
        ->assertJsonPath('code', 'tours.errors.not_finished')
        ->assertJsonPath('message', 'Finish every stop and the check before completing the tour.');

    $session = $this->postJson(route('api.v1.tours.assessment', 'heart-in-five-minutes'))->json('data.id');

    $this->postJson(route('api.v1.tours.complete', 'heart-in-five-minutes'))->assertStatus(409);

    $this->postJson(route('api.v1.assessments.submit', $session))->assertOk();

    $this->postJson(route('api.v1.tours.complete', 'heart-in-five-minutes'))
        ->assertOk()
        ->assertJsonPath('data.status', 'completed')
        ->assertJsonPath('data.assessmentSessionId', $session);

    $event = LearningEvent::query()->where('event_type', LearningEventType::TourCompleted)->sole();

    expect($event->user_id)->toBe($this->user->id)
        ->and($event->context_type)->toBe('tour')
        ->and($event->context_id)->toBe($this->tour->id)
        ->and($event->payload)->toBe(['assessed' => true]);

    $completedAt = TourProgress::query()->sole()->completed_at;

    $this->postJson(route('api.v1.tours.complete', 'heart-in-five-minutes'))->assertOk();

    // Starting again reopens the tour but never records a second completion.
    putProgress($this, ['event' => 'start'])
        ->assertJsonPath('data.status', 'in_progress')
        ->assertJsonPath('data.currentStopKey', 'chambers');

    expect(tourCompletions())->toBe(1)
        ->and(TourProgress::query()->sole()->completed_at?->toIso8601String())->toBe($completedAt?->toIso8601String());
});

it('requires every available stop to be completed', function (): void {
    $this->actingAs($this->user);

    walkStops($this, ['chambers', 'valves', 'vessels', 'blood-flow']);
    $session = $this->postJson(route('api.v1.tours.assessment', 'heart-in-five-minutes'))->json('data.id');
    $this->postJson(route('api.v1.assessments.submit', $session))->assertOk();

    $this->postJson(route('api.v1.tours.complete', 'heart-in-five-minutes'))->assertStatus(409);

    walkStops($this, ['function']);

    $this->postJson(route('api.v1.tours.complete', 'heart-in-five-minutes'))->assertOk();
    expect(tourCompletions())->toBe(1);
});

it('completes without a check when no question can be served', function (): void {
    $this->tour->questions()->update(['status' => QuestionStatus::Draft]);
    $this->actingAs($this->user);
    walkStops($this);

    $this->postJson(route('api.v1.tours.complete', 'heart-in-five-minutes'))->assertOk();

    expect(LearningEvent::query()->where('event_type', LearningEventType::TourCompleted)->sole()->payload)
        ->toBe(['assessed' => false]);
});

it('never reuses or accepts another student\'s session', function (): void {
    $other = User::factory()->create();
    $foreign = new AssessmentSession([
        'mode' => AssessmentMode::Practice, 'scope_type' => AssessmentScope::Organ, 'scope_slug' => 'heart',
        'title' => 'Not yours', 'question_count' => 4, 'pass_mark' => 70, 'started_at' => now(),
    ]);
    $foreign->uuid = (string) Str::uuid();
    $foreign->user_id = $other->id;
    $foreign->status = AssessmentStatus::Submitted;
    $foreign->save();

    $this->actingAs($this->user);
    walkStops($this);
    TourProgress::query()->where('user_id', $this->user->id)->update(['assessment_session_id' => $foreign->id]);

    // Not shown, not accepted as submitted, not reused.
    $this->getJson(route('api.v1.tours.show', 'heart-in-five-minutes'))
        ->assertJsonPath('data.progress.assessmentSessionId', null);
    $this->postJson(route('api.v1.tours.complete', 'heart-in-five-minutes'))->assertStatus(409);

    $mine = $this->postJson(route('api.v1.tours.assessment', 'heart-in-five-minutes'))->assertOk()->json('data.id');

    expect($mine)->not->toBe($foreign->uuid)
        ->and(AssessmentSession::query()->where('uuid', $mine)->sole()->user_id)->toBe($this->user->id)
        ->and(tourCompletions())->toBe(0);
});

it('has activity phrases for tour_completed in both languages, and it is server-recorded only', function (): void {
    expect(LearningEventType::TourCompleted->isClientReportable())->toBeFalse()
        ->and(trans('progress.activity.one.tour_completed', [], 'en'))->toBe('Finished a guided tour')
        ->and(trans('progress.activity.one.tour_completed', [], 'bn'))->not->toBe('progress.activity.one.tour_completed');
});

it('keeps the tour services free of request, auth and session reads', function (): void {
    foreach (glob(app_path('Services/Tours/*.php')) ?: [] as $file) {
        $source = (string) file_get_contents($file);

        expect($source)->not->toMatch('/\b(request|auth|session)\(\)/')
            ->and($source)->not->toContain('Facades\\Auth')
            ->and($source)->not->toContain('Facades\\Request')
            ->and($source)->not->toContain('Facades\\Session')
            ->and($source)->toContain('declare(strict_types=1);');
    }
});
