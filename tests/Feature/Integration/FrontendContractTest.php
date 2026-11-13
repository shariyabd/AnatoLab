<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\Support\ExamFixture;
use Tests\Support\TsContract;

/*
| Cross-lane wire contracts — handover 18 W2-INTEGRATE.
|
| The exam, AI and dashboard pages were written against the interfaces in
| resources/js/types/{exams,tutor}.ts while the Resources were written in
| parallel against the handover's prose. This file checks the real JSON
| against the TypeScript itself (Tests\Support\TsContract): every required key
| present, no undeclared key, and each value the right JSON kind. A rename on
| either side fails here instead of rendering `undefined` in a browser.
|
| It also pins the request bodies other lanes' pages send — Explore's and the
| Body Atlas's "Quiz me", the tutor's "Quiz me" — against the endpoints that
| receive them, and the search palette's structure link against Explore's
| `?structure=` deep link.
*/

beforeEach(function (): void {
    $this->student = User::factory()->create(['name' => 'Ada Lovelace']);
    $this->actingAs($this->student);
    $this->fixture = ExamFixture::organ('heart', mcq: 12, spatial: 2, short: 1);
    $this->ts = TsContract::load('resources/js/types/exams.ts', 'resources/js/types/tutor.ts');
});

/**
 * @param  array<string, mixed>|mixed  $value
 */
function expectShape(TsContract $ts, string $interface, mixed $value, string $where): void
{
    expect($ts->violations($interface, $value, $where))->toBe([]);
}

/**
 * @return array<string, mixed>
 */
function inertiaProps(TestResponse $response): array
{
    $page = $response->assertOk()->viewData('page');

    /** @var array<string, mixed> $props */
    $props = json_decode(json_encode($page['props'], JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

    return $props;
}

/**
 * Sit a session through the API, answering the first `$right` questions
 * correctly and the rest wrongly; returns the session id.
 */
function contractSit(object $test, string $mode, int $count, int $right): string
{
    $id = $test->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => $mode,
        'question_count' => $count,
        'timed' => $mode === 'exam',
    ]))->assertCreated()->json('data.id');

    $asked = collect($test->getJson("/api/v1/assessments/{$id}")->json('data.questions'))->pluck('id');

    foreach ($asked as $index => $questionId) {
        $question = collect($test->fixture->all())->firstWhere('id', (int) $questionId);

        $test->postJson("/api/v1/assessments/{$id}/answers", [
            'question_id' => $question->id,
            ...($index < $right ? $test->fixture->rightBody($question) : $test->fixture->wrongBody($question)),
            'time_spent_ms' => 100,
            'hint_used' => false,
        ])->assertOk();
    }

    return (string) $id;
}

it('serves Session, practice feedback and Result exactly as types/exams.ts declares', function (): void {
    $ts = $this->ts;

    // Practice: the whole 15-question pool, so spatial questions are in it.
    $started = $this->postJson('/api/v1/assessments', ExamFixture::startBody(['question_count' => 15]))
        ->assertCreated()
        ->json('data');
    expectShape($ts, 'ExamSession', $started, 'POST /assessments');

    $id = $started['id'];
    $session = $this->getJson("/api/v1/assessments/{$id}")->json('data');
    expectShape($ts, 'ExamSession', $session, 'GET /assessments/{id}');

    foreach ($session['questions'] as $index => $question) {
        expectShape($ts, 'ExamQuestion', $question, "questions.{$index}");

        foreach ($question['options'] as $o => $option) {
            expectShape($ts, 'ExamOption', $option, "questions.{$index}.options.{$o}");
        }
    }

    foreach ($session['organs'] as $slug => $organ) {
        expect($organ)->toHaveKeys(['id', 'slug', 'name', 'modelUrl', 'structures']);
    }

    // Answer every question wrongly: feedback on each, weak structures after.
    foreach ($session['questions'] as $question) {
        $model = collect($this->fixture->all())->firstWhere('id', (int) $question['id']);
        $answer = $this->postJson("/api/v1/assessments/{$id}/answers", [
            'question_id' => $model->id,
            ...$this->fixture->wrongBody($model),
            'time_spent_ms' => 50,
            'hint_used' => false,
        ])->assertOk()->json('data');

        expectShape($ts, 'AnswerResponse', $answer, "answer {$question['type']}");
        expectShape($ts, 'PracticeFeedback', $answer['feedback'], "feedback {$question['type']}");
    }

    $after = $this->getJson("/api/v1/assessments/{$id}")->json('data');
    foreach ($after['answers'] as $questionId => $state) {
        expectShape($ts, 'ExamAnswerState', $state, "answers.{$questionId}");
    }

    $result = $this->postJson("/api/v1/assessments/{$id}/submit")->assertOk()->json('data');
    expectShape($ts, 'ExamResult', $result, 'POST submit');
    expectShape($ts, 'ExamResult', $this->getJson("/api/v1/assessments/{$id}/result")->json('data'), 'GET result');
    expectShape($ts, 'IntegritySummary', $result['integrity'], 'result.integrity');

    expect($result['byOrgan'])->not->toBeEmpty()
        ->and($result['weakStructures'])->not->toBeEmpty()
        ->and($result['review'])->not->toBeEmpty();

    foreach ($result['byOrgan'] as $row) {
        expectShape($ts, 'ResultByOrgan', $row, 'result.byOrgan');
    }
    foreach ($result['weakStructures'] as $row) {
        expectShape($ts, 'WeakStructure', $row, 'result.weakStructures');
    }
    foreach ($result['review'] as $row) {
        expectShape($ts, 'ReviewItem', $row, 'result.review');
    }

    foreach ($this->getJson('/api/v1/assessments')->assertOk()->json('data') as $row) {
        expectShape($ts, 'HistoryItem', $row, 'GET /assessments');
    }
});

it('serves an exam result with its certificate link and the public certificate page', function (): void {
    $id = contractSit($this, 'exam', 10, 10);

    $exam = $this->getJson("/api/v1/assessments/{$id}")->json('data');
    expect($exam['status'])->toBe('in_progress');

    $result = $this->postJson("/api/v1/assessments/{$id}/submit")->assertOk()->json('data');
    expectShape($this->ts, 'ExamResult', $result, 'exam result');
    expectShape($this->ts, 'CertificateLink', $result['certificate'], 'result.certificate');

    auth()->logout();
    $page = inertiaProps($this->get('/certificates/'.$result['certificate']['code']));
    expectShape($this->ts, 'CertificateDto', $page['certificate'], 'Certificates/Show');
});

it('gives the exam pages and the dashboard the props their components declare', function (): void {
    $finished = contractSit($this, 'practice', 5, 3);
    $this->postJson("/api/v1/assessments/{$finished}/submit")->assertOk();
    $open = $this->postJson('/api/v1/assessments', ExamFixture::startBody(['mode' => 'exam', 'timed' => true]))
        ->json('data.id');

    $index = inertiaProps($this->get('/exams'));
    expectShape($this->ts, 'ExamScopes', $index['scopes'], 'Exams/Index scopes');
    expectShape($this->ts, 'ExamStats', $index['stats'], 'Exams/Index stats');
    expectShape($this->ts, 'ExamScopeOrgan', $index['scopes']['organs'][0], 'scopes.organs.0');
    expectShape($this->ts, 'ExamScopeSystem', $index['scopes']['systems'][0], 'scopes.systems.0');
    foreach ($index['history'] as $row) {
        expectShape($this->ts, 'HistoryItem', $row, 'Exams/Index history');
    }

    expectShape($this->ts, 'ExamSession', inertiaProps($this->get("/exams/{$open}"))['session'], 'Exams/Take');
    expectShape($this->ts, 'ExamResult', inertiaProps($this->get("/exams/{$finished}/result"))['result'], 'Exams/Result');

    $dashboard = inertiaProps($this->get('/dashboard'));
    expect($dashboard['recentExams'])->toHaveCount(2)
        ->and($dashboard['recentExams'][0]['id'])->toBe($open);
    foreach ($dashboard['recentExams'] as $row) {
        expectShape($this->ts, 'HistoryItem', $row, 'Dashboard recentExams');
    }
});

it('matches the AI agent endpoints to types/tutor.ts and ExamDebrief', function (): void {
    $practice = $this->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart'])->assertCreated()->json('data');
    expectShape($this->ts, 'PracticeSessionResponse', $practice, 'POST /ai/practice');
    // The tutor's "Quiz me" then visits /exams/{sessionId}.
    $this->get("/exams/{$practice['sessionId']}")->assertOk();

    $id = contractSit($this, 'practice', 5, 1);
    $this->postJson("/api/v1/assessments/{$id}/submit")->assertOk();

    expectShape(
        $this->ts,
        'ExamDebrief',
        $this->postJson("/api/v1/assessments/{$id}/debrief")->assertOk()->json('data'),
        'POST debrief',
    );

    $plan = $this->postJson('/api/v1/ai/study-plan', [])->assertOk()->json('data');
    expectShape($this->ts, 'StudyPlan', $plan, 'POST /ai/study-plan');
    foreach ($plan['focusAreas'] as $row) {
        expectShape($this->ts, 'StudyPlanFocusArea', $row, 'study-plan focusAreas');
    }
    foreach ($plan['steps'] as $row) {
        expectShape($this->ts, 'StudyPlanStep', $row, 'study-plan steps');
    }

    $agents = $this->getJson('/api/v1/ai/agents')->assertOk()->json('data');
    expect($agents)->toHaveCount(4);
    foreach ($agents as $row) {
        expectShape($this->ts, 'TutorAgent', $row, 'GET /ai/agents');
    }
});

it('accepts the "Quiz me" body Explore and the Body Atlas send, and returns the id they read', function (): void {
    // resources/js/Components/Explore/exploreActions.ts::startOrganPractice and
    // resources/js/composables/useBodyAtlasPractice.ts post exactly this.
    $id = $this->postJson('/api/v1/assessments', [
        'scope_type' => 'organ',
        'scope_slug' => 'heart',
        'mode' => 'practice',
        'question_count' => 10,
        'timed' => false,
        'proctored' => false,
    ])->assertCreated()->json('data.id');

    expect($id)->toBeString();
    $this->get("/exams/{$id}")->assertOk();
});

it('links a structure search result to an Explore page that can honour ?structure=', function (): void {
    $structure = $this->fixture->structures[0];

    $hit = collect($this->getJson('/api/v1/search?q='.urlencode($structure->name))->assertOk()->json('data'))
        ->firstWhere('type', 'structure');

    expect($hit['href'])->toBe("/explore/heart?structure={$structure->id}");

    // Explore.vue selects the id only when the organ prop lists it, as a string.
    $props = inertiaProps($this->get($hit['href']));
    expect(collect($props['organ']['structures'])->pluck('id')->all())->toContain((string) $structure->id);
});

it('fails on a renamed, missing, extra or mistyped key (the checker itself)', function (): void {
    $violations = $this->ts->violations('HistoryItem', [
        'id' => 7,
        'title' => 'Heart',
        'mode' => 'exam',
        'status' => 'submitted',
        'percent' => null,
        'passed' => 'yes',
        'submitted_at' => null,
    ]);

    expect($violations)->toContain('$.id: expected string, got int')
        ->toContain('$.passed: expected boolean | null, got string')
        ->toContain('$.submittedAt: missing (required by HistoryItem)')
        ->toContain('$.questionCount: missing (required by HistoryItem)')
        ->toContain('$.submitted_at: not declared on HistoryItem');
});
