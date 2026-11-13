<?php

declare(strict_types=1);

use App\Enums\AssessmentMode;
use App\Enums\AssessmentScope;
use App\Enums\TopicType;
use App\Exceptions\Assessment\NoQuestionsAvailableException;
use App\Models\AssessmentSession;
use App\Models\BodySystem;
use App\Models\LearningMastery;
use App\Models\Question;
use App\Models\User;
use App\Services\Assessment\AssessmentSessionService;
use App\Services\Assessment\SessionOptions;
use Tests\Support\ExamFixture;

/*
| Starting a session: POST /api/v1/assessments (handover 18, C2).
*/

beforeEach(function (): void {
    $this->student = User::factory()->create();
    $this->actingAs($this->student);
});

it('rejects a guest', function (): void {
    auth()->logout();

    $this->postJson('/api/v1/assessments', ExamFixture::startBody())->assertUnauthorized();
});

it('starts an organ practice session with a random server-side selection', function (): void {
    $fixture = ExamFixture::organ('heart', mcq: 6, spatial: 2, short: 1);

    $response = $this->postJson('/api/v1/assessments', ExamFixture::startBody(['question_count' => 5]))
        ->assertCreated()
        ->assertJsonPath('data.mode', 'practice')
        ->assertJsonPath('data.status', 'in_progress')
        ->assertJsonPath('data.passMark', 70)
        ->assertJsonPath('data.timeLimitSeconds', null)
        ->assertJsonPath('data.expiresAt', null)
        ->assertJsonPath('data.remainingSeconds', null)
        ->assertJsonPath('data.proctored', false)
        ->assertJsonPath('data.title', 'Heart practice')
        ->assertJsonCount(5, 'data.questions')
        ->assertJsonStructure(['data' => [
            'id', 'title', 'mode', 'status', 'passMark', 'timeLimitSeconds', 'startedAt', 'expiresAt',
            'remainingSeconds', 'proctored',
            'questions' => [['id', 'type', 'question', 'difficulty', 'organSlug', 'options']],
            'organs' => ['heart' => ['id', 'slug', 'name', 'modelUrl', 'structures']],
            'answers',
        ]]);

    $session = AssessmentSession::query()->sole();
    $ids = collect($fixture->all())->pluck('id')->map(fn ($id) => (string) $id);

    expect($response->json('data.id'))->toBe($session->uuid)
        ->and($session->user_id)->toBe($this->student->id)
        ->and(collect($response->json('data.questions'))->pluck('id')->diff($ids))->toBeEmpty()
        ->and($response->json('data.questions.0.organSlug'))->toBe('heart')
        // An empty answer map is a JSON object, not a list.
        ->and($response->getContent())->toContain('"answers":{}');
});

it('times an exam at sixty seconds per question', function (): void {
    ExamFixture::organ('heart', mcq: 10, spatial: 0, short: 0);

    $response = $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => 'exam',
        'question_count' => 10,
        'timed' => true,
        'proctored' => true,
    ]))->assertCreated()
        ->assertJsonPath('data.timeLimitSeconds', 600)
        ->assertJsonPath('data.proctored', true)
        ->assertJsonPath('data.title', 'Heart exam');

    // Proctored: the clock waits for the consent check (POST …/begin).
    expect($response->json('data.remainingSeconds'))->toBe(600)
        ->and($response->json('data.expiresAt'))->toBeNull()
        ->and($response->json('data.awaitingStart'))->toBeTrue();
});

it('starts an unproctored exam clock immediately', function (): void {
    ExamFixture::organ('heart', mcq: 10, spatial: 0, short: 0);

    $response = $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => 'exam',
        'question_count' => 10,
        'timed' => true,
        'proctored' => false,
    ]))->assertCreated()
        ->assertJsonPath('data.awaitingStart', false);

    expect($response->json('data.remainingSeconds'))->toBeGreaterThanOrEqual(599)
        ->and($response->json('data.expiresAt'))->not->toBeNull();
});

it('serves fewer questions than asked when the pool is smaller', function (): void {
    ExamFixture::organ('heart', mcq: 3, spatial: 0, short: 0);

    $this->postJson('/api/v1/assessments', ExamFixture::startBody(['question_count' => 10]))
        ->assertCreated()
        ->assertJsonCount(3, 'data.questions');

    expect(AssessmentSession::query()->sole()->question_count)->toBe(3);
});

it('filters by difficulty when the level has enough questions', function (): void {
    $system = BodySystem::factory()->create();
    ExamFixture::organ('heart', mcq: 3, spatial: 0, short: 0, system: $system, difficulty: 1);
    $heart = App\Models\Organ::query()->where('slug', 'heart')->sole();
    $hard = Question::factory()->published()->for($heart)->count(5)->create(['difficulty' => 3]);

    $response = $this->postJson('/api/v1/assessments', ExamFixture::startBody(['difficulty' => 3]))
        ->assertCreated()
        ->assertJsonCount(5, 'data.questions')
        ->assertJsonPath('data.notice', null);

    expect(collect($response->json('data.questions'))->pluck('id')->sort()->values()->all())
        ->toBe($hard->pluck('id')->map(fn ($id) => (string) $id)->sort()->values()->all());
});

it('tops a short difficulty level up from the nearest levels and says so', function (): void {
    $system = BodySystem::factory()->create();
    ExamFixture::organ('heart', mcq: 6, spatial: 0, short: 0, system: $system, difficulty: 1);
    $heart = App\Models\Organ::query()->where('slug', 'heart')->sole();
    $hard = Question::factory()->published()->for($heart)->count(3)->create(['difficulty' => 3]);
    $middle = Question::factory()->published()->for($heart)->count(4)->create(['difficulty' => 2]);

    $response = $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'difficulty' => 3,
        'question_count' => 10,
    ]))->assertCreated()
        ->assertJsonCount(10, 'data.questions')
        ->assertJsonPath(
            'data.notice',
            'Only 3 Advanced questions are available here, so 7 questions come from the nearest difficulty levels.',
        );

    $byLevel = collect($response->json('data.questions'))->countBy('difficulty');

    // Every Advanced question, then the closest level (all Intermediate)
    // before any Foundation.
    expect($byLevel->get(3))->toBe(3)
        ->and($byLevel->get(2))->toBe(4)
        ->and($byLevel->get(1))->toBe(3)
        ->and(collect($response->json('data.questions'))->pluck('id')->intersect($hard->pluck('id')->map(fn ($id) => (string) $id)))
        ->toHaveCount(3)
        ->and($middle)->toHaveCount(4);

    // The notice is derived from the paper, so a reload says the same.
    $this->getJson('/api/v1/assessments/'.$response->json('data.id'))
        ->assertJsonPath('data.notice', $response->json('data.notice'));
});

it('makes a ten-question exam possible for every seeded organ at any difficulty', function (): void {
    $this->seed(Database\Seeders\DatabaseSeeder::class);

    $organs = App\Models\Organ::query()->published()->whereIn('id', Question::query()->select('organ_id'))->pluck('slug');
    expect($organs)->not->toBeEmpty();

    foreach ($organs as $slug) {
        // 44 organs × 3 difficulties outruns the per-user API limit, which
        // is not what this test is about.
        Illuminate\Support\Facades\RateLimiter::clear(sha1((string) auth()->id()));
        Illuminate\Support\Facades\Cache::flush();

        foreach ([1, 2, 3] as $difficulty) {
            $id = $this->postJson('/api/v1/assessments', ExamFixture::startBody([
                'scope_slug' => $slug,
                'mode' => 'exam',
                'timed' => true,
                'question_count' => 10,
                'difficulty' => $difficulty,
            ]))->assertCreated()->assertJsonCount(10, 'data.questions')->json('data.id');

            // Closed before the next start: an open exam keeps its questions
            // out of every new session (OpenExamAnswerKeyTest).
            $this->postJson("/api/v1/assessments/{$id}/submit")->assertOk();
        }
    }
});

it('never serves draft or review questions', function (): void {
    $fixture = ExamFixture::organ('heart', mcq: 1, spatial: 0, short: 0);
    Question::factory()->for($fixture->organ)->create();
    Question::factory()->inReview()->for($fixture->organ)->create();

    $this->postJson('/api/v1/assessments', ExamFixture::startBody())
        ->assertCreated()
        ->assertJsonCount(1, 'data.questions');
});

it('draws a system session from every organ in the system', function (): void {
    $system = BodySystem::factory()->create(['slug' => 'cardio', 'name' => 'Cardiovascular System']);
    ExamFixture::organ('heart', mcq: 3, spatial: 0, short: 0, system: $system);
    ExamFixture::organ('vessels', mcq: 3, spatial: 0, short: 0, system: $system);
    ExamFixture::organ('brain', mcq: 3, spatial: 0, short: 0);

    $response = $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'scope_type' => 'system',
        'scope_slug' => 'cardio',
        'question_count' => 10,
    ]))->assertCreated()
        ->assertJsonPath('data.title', 'Cardiovascular System practice')
        ->assertJsonCount(6, 'data.questions');

    expect(collect($response->json('data.questions'))->pluck('organSlug')->unique()->sort()->values()->all())
        ->toBe(['heart', 'vessels'])
        ->and(array_keys($response->json('data.organs')))->toEqualCanonicalizing(['heart', 'vessels']);
});

it('answers 422 for a scope with no questions', function (): void {
    ExamFixture::organ('heart', mcq: 2, spatial: 0, short: 0);

    $this->postJson('/api/v1/assessments', ExamFixture::startBody(['scope_slug' => 'spleen']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('scope_type');

    expect(AssessmentSession::query()->count())->toBe(0);
});

it('validates the body', function (array $body, string $field): void {
    $this->postJson('/api/v1/assessments', ExamFixture::startBody($body))->assertJsonValidationErrors($field);
})->with([
    'unknown scope' => [['scope_type' => 'everything'], 'scope_type'],
    'ai is not client-selectable' => [['scope_type' => 'ai'], 'scope_type'],
    'organ needs a slug' => [['scope_slug' => null], 'scope_slug'],
    'unknown mode' => [['mode' => 'quiz'], 'mode'],
    'too few' => [['question_count' => 4], 'question_count'],
    'too many' => [['question_count' => 41], 'question_count'],
    'difficulty range' => [['difficulty' => 4], 'difficulty'],
    'timed required' => [['timed' => null], 'timed'],
]);

it('lets a mixed session span every organ without a slug', function (): void {
    ExamFixture::organ('heart', mcq: 3, spatial: 0, short: 0);
    ExamFixture::organ('brain', mcq: 3, spatial: 0, short: 0);

    $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'scope_type' => 'mixed',
        'scope_slug' => null,
        'question_count' => 6,
    ]))->assertCreated()
        ->assertJsonPath('data.title', 'Mixed review practice')
        ->assertJsonCount(6, 'data.questions');
});

it('weights a mixed session toward the student\'s weakest structures', function (): void {
    $fixture = ExamFixture::organ('heart', mcq: 0, spatial: 20, short: 0);
    $weak = $fixture->spatial[0];

    foreach ($fixture->structures as $structure) {
        LearningMastery::factory()
            ->for($this->student)
            ->forTopic(TopicType::Structure, $structure->id)
            ->scoring($structure->id === $weak->correct_structure_id ? 0.0 : 100.0)
            ->create();
    }

    $service = app(AssessmentSessionService::class);
    $options = new SessionOptions(AssessmentMode::Practice, AssessmentScope::Mixed, questionCount: 5);
    $hits = 0;

    for ($run = 0; $run < 40; $run++) {
        $session = $service->start($this->student, $options);
        $hits += $session->answers()->where('question_id', $weak->id)->exists() ? 1 : 0;
    }

    // Uniform selection would include it 25% of the time (10 of 40); at weight
    // 5 against 1 it is expected ~70% of the time.
    expect($hits)->toBeGreaterThan(20);
});

it('refuses to randomly select an ai-scoped session', function (): void {
    ExamFixture::organ('heart');

    app(AssessmentSessionService::class)->start(
        $this->student,
        new SessionOptions(AssessmentMode::Practice, AssessmentScope::Ai, questionCount: 5),
    );
})->throws(InvalidArgumentException::class);

it('throws a domain exception when the service finds nothing', function (): void {
    app(AssessmentSessionService::class)->start(
        $this->student,
        new SessionOptions(AssessmentMode::Practice, AssessmentScope::Mixed, questionCount: 5),
    );
})->throws(NoQuestionsAvailableException::class);

it('lists the student\'s history newest first', function (): void {
    ExamFixture::organ('heart', mcq: 5, spatial: 0, short: 0);

    $first = $this->postJson('/api/v1/assessments', ExamFixture::startBody())->json('data.id');
    $this->travel(1)->minutes();
    $second = $this->postJson('/api/v1/assessments', ExamFixture::startBody(['mode' => 'exam']))->json('data.id');

    $this->postJson("/api/v1/assessments/{$first}/submit")->assertOk();

    $other = User::factory()->create();
    $this->actingAs($other)->postJson('/api/v1/assessments', ExamFixture::startBody())->assertCreated();

    $this->actingAs($this->student)
        ->getJson('/api/v1/assessments')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $second)
        ->assertJsonPath('data.0.status', 'in_progress')
        ->assertJsonPath('data.0.percent', null)
        ->assertJsonPath('data.0.passed', null)
        ->assertJsonPath('data.0.submittedAt', null)
        ->assertJsonPath('data.1.id', $first)
        ->assertJsonPath('data.1.status', 'submitted')
        ->assertJsonPath('data.1.percent', 0)
        ->assertJsonPath('data.1.passed', false)
        ->assertJsonPath('data.1.questionCount', 5)
        ->assertJsonStructure(['data' => [['id', 'title', 'mode', 'status', 'percent', 'passed', 'submittedAt', 'questionCount']]]);
});
