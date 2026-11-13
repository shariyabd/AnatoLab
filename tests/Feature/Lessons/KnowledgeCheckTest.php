<?php

declare(strict_types=1);

use App\Enums\LessonStepType;
use App\Enums\QuestionStatus;
use App\Models\Attempt;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\User;
use Database\Seeders\AnatomySeeder;
use Database\Seeders\LessonCheckpointSeeder;
use Database\Seeders\LessonSeeder;
use Database\Seeders\OrganLessonSeeder;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Knowledge checks (handover 18, W2-PAGES-B).
|
| A knowledge-check step reaches the client as `{prompt, reference, options}`
| with options as ids and labels only, and is graded by
| POST /api/v1/lessons/{lesson}/steps/{step}/check. The correct answer must
| not reach the browser until after an answer has been recorded (invariant 4).
*/

beforeEach(function (): void {
    $this->student = User::factory()->create();
    $this->actingAs($this->student);

    $this->organ = Organ::factory()->published()->create();

    $this->lesson = Lesson::factory()->published()->for($this->organ)->create([
        'slug' => 'check-lesson',
        'content' => ['steps' => [
            [
                'type' => LessonStepType::Objective->value,
                'title' => 'Start',
                'payload' => ['body' => 'Hello.', 'outcomes' => []],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Check yourself',
                // An author-written answer in the JSON must never ride along.
                'payload' => [
                    'prompt' => 'Which chamber pushes blood into the aorta?',
                    'reference' => 'check-lesson.aorta',
                    'answer' => 'left-ventricle',
                    'correctOptionId' => 99,
                ],
            ],
            [
                'type' => LessonStepType::KnowledgeCheck->value,
                'title' => 'Ungraded',
                'payload' => ['prompt' => 'No question behind this one?', 'reference' => 'check-lesson.none'],
            ],
        ]],
    ]);

    $this->question = Question::factory()->published()->for($this->organ)->create([
        'lesson_id' => $this->lesson->getKey(),
        'question' => 'Which chamber pushes blood into the aorta?',
        'explanation' => 'The left ventricle pushes blood into the aorta.',
        'metadata' => ['reference' => 'check-lesson.aorta', 'lesson_slug' => 'check-lesson'],
    ]);

    $this->wrong = QuestionOption::factory()->for($this->question)->create(['label' => 'The right atrium', 'value' => 'ra']);
    $this->right = QuestionOption::factory()->correct()->for($this->question)->create(['label' => 'The left ventricle', 'value' => 'lv']);
});

it('ships a knowledge check as prompt, reference and option labels, with no answer key', function (): void {
    $response = $this->getJson('/api/v1/lessons/check-lesson')->assertOk();

    $payload = $response->json('data.steps.1.payload');

    expect(array_keys($payload))->toBe(['prompt', 'reference', 'options'])
        ->and($payload['options'])->toEqualCanonicalizing([
            ['id' => (string) $this->wrong->getKey(), 'label' => 'The right atrium'],
            ['id' => (string) $this->right->getKey(), 'label' => 'The left ventricle'],
        ]);

    // Hash order, not authored order: stable across reloads, no position tell.
    expect($this->getJson('/api/v1/lessons/check-lesson')->json('data.steps.1.payload.options'))->toBe($payload['options']);

    expect($response->json('data.steps'))->toCarryNoAnswerKey();
    expect($response->getContent())->not->toContain('left-ventricle')
        ->and($response->getContent())->not->toContain('The left ventricle pushes');
});

it('ships a knowledge check with no graded question as an empty option list', function (): void {
    $this->getJson('/api/v1/lessons/check-lesson')
        ->assertOk()
        ->assertJsonPath('data.steps.2.payload.options', []);
});

it('strips the answer key from the lesson page props as well', function (): void {
    $this->get('/lessons/check-lesson')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Lessons/Show', false)
            ->has('lesson.steps.1.payload.options', 2)
            ->missing('lesson.steps.1.payload.answer')
            ->missing('lesson.steps.1.payload.correctOptionId')
            ->missing('lesson.steps.1.payload.options.1.isCorrect')
            ->missing('lesson.steps.1.payload.options.1.value')
            ->where('xpReward', 50)
        );
});

it('grades a right answer server-side and records an attempt', function (): void {
    $this->postJson('/api/v1/lessons/check-lesson/steps/1/check', ['option' => $this->right->getKey()])
        ->assertOk()
        ->assertExactJson(['data' => [
            'wasCorrect' => true,
            'correctLabel' => 'The left ventricle',
            'explanation' => 'The left ventricle pushes blood into the aorta.',
        ]]);

    $attempt = Attempt::query()->sole();

    expect($attempt->user_id)->toBe($this->student->getKey())
        ->and($attempt->question_id)->toBe($this->question->getKey())
        ->and($attempt->is_correct)->toBeTrue();
});

it('grades a wrong answer and reveals the right label only afterwards', function (): void {
    $response = $this->postJson('/api/v1/lessons/check-lesson/steps/1/check', ['option' => $this->wrong->getKey()])
        ->assertOk()
        ->assertJsonPath('data.wasCorrect', false)
        ->assertJsonPath('data.correctLabel', 'The left ventricle');

    // The reveal uses the C2 names, never the raw column or an option id.
    expect($response->json())->toCarryNoAnswerKey();
    expect(Attempt::query()->sole()->is_correct)->toBeFalse();
});

it('records one attempt per check, so replaying the revealed answer earns nothing', function (): void {
    $this->postJson('/api/v1/lessons/check-lesson/steps/1/check', ['option' => $this->wrong->getKey()])
        ->assertOk()
        ->assertJsonPath('data.wasCorrect', false);

    foreach (range(1, 3) as $_) {
        $this->postJson('/api/v1/lessons/check-lesson/steps/1/check', ['option' => $this->right->getKey()])
            ->assertOk()
            ->assertJsonPath('data.wasCorrect', true)
            ->assertJsonPath('data.correctLabel', 'The left ventricle');
    }

    expect(Attempt::query()->count())->toBe(1)
        ->and(Attempt::query()->sole()->is_correct)->toBeFalse()
        ->and(app(App\Services\Progress\GamificationService::class)->calculateXp($this->student))->toBe(0);
});

it('refuses an option that belongs to another question', function (): void {
    $foreign = QuestionOption::factory()->correct()->create();

    $this->postJson('/api/v1/lessons/check-lesson/steps/1/check', ['option' => $foreign->getKey()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('option');

    expect(Attempt::query()->count())->toBe(0);
});

it('404s a step that is not a graded knowledge check', function (int $step): void {
    $this->postJson("/api/v1/lessons/check-lesson/steps/{$step}/check", ['option' => $this->right->getKey()])
        ->assertNotFound();

    expect(Attempt::query()->count())->toBe(0);
})->with([
    'an objective step' => 0,
    'a check with no question behind it' => 2,
    'past the end' => 9,
]);

it('ignores a draft question bound to the step', function (): void {
    $this->question->update(['status' => QuestionStatus::Draft]);

    $this->postJson('/api/v1/lessons/check-lesson/steps/1/check', ['option' => $this->right->getKey()])
        ->assertNotFound();
});

it('validates the option', function (): void {
    $this->postJson('/api/v1/lessons/check-lesson/steps/1/check', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('option');
});

it('404s an unknown or unpublished lesson', function (): void {
    $draft = Lesson::factory()->for($this->organ)->create(['slug' => 'draft-lesson']);

    $this->postJson('/api/v1/lessons/nope/steps/1/check', ['option' => 1])->assertNotFound();
    $this->postJson("/api/v1/lessons/{$draft->slug}/steps/1/check", ['option' => 1])->assertNotFound();
});

it('sends a guest to log in', function (): void {
    auth()->logout();

    $this->postJson('/api/v1/lessons/check-lesson/steps/1/check', ['option' => $this->right->getKey()])
        ->assertUnauthorized();
});

it('suggests the next unfinished lesson on the same organ first', function (): void {
    Lesson::factory()->published()->for(Organ::factory()->published())->create(['title' => 'Aaa elsewhere']);
    Lesson::factory()->published()->for($this->organ)->create(['slug' => 'same-organ', 'title' => 'Zzz same organ']);

    $this->get('/lessons/check-lesson')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('nextLesson.slug', 'same-organ'));
});

it('binds a graded question to every seeded knowledge check, old and new', function (): void {
    $this->seed([AnatomySeeder::class, LessonSeeder::class, OrganLessonSeeder::class, LessonCheckpointSeeder::class]);
    $this->seed(LessonCheckpointSeeder::class); // idempotent

    $service = app(App\Services\Lessons\LessonService::class);
    $checks = 0;

    foreach (Lesson::query()->published()->where('slug', '!=', 'check-lesson')->with('organ')->get() as $lesson) {
        $bound = $service->checkpointsFor($lesson);

        foreach (App\Services\Lessons\LessonSteps::of($lesson) as $step) {
            if ($step['type'] !== LessonStepType::KnowledgeCheck) {
                continue;
            }

            $checks++;
            expect(array_key_exists($step['index'], $bound))->toBeTrue("{$lesson->slug} step {$step['index']} has no graded question");
            expect($bound[$step['index']]->options->where('is_correct', true))->toHaveCount(1);
        }
    }

    expect($checks)->toBe(4 + 15)
        ->and(Question::query()->whereNotNull('lesson_id')->where('lesson_id', '!=', $this->lesson->getKey())->count())->toBe(4 + 15);
});
