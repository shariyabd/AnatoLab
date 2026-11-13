<?php

declare(strict_types=1);

use App\Enums\AssessmentMode;
use App\Enums\AssessmentScope;
use App\Enums\AssessmentStatus;
use App\Models\AssessmentSession;
use App\Models\Attempt;
use App\Models\Organ;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\User;
use App\Services\Assessment\QuizStatsService;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/*
| QuizStatsService — the quiz picker's "your best" figure (handover 18,
| W2-PAGES-B). Counts only this student's recorded verdicts.
*/

function statsSession(User $user, string $slug, float $percent, AssessmentStatus $status = AssessmentStatus::Submitted): void
{
    $session = new AssessmentSession([
        'mode' => AssessmentMode::Exam,
        'scope_type' => AssessmentScope::Organ,
        'scope_slug' => $slug,
        'title' => 'Exam',
        'question_count' => 10,
        'pass_mark' => 70,
        'started_at' => now(),
    ]);

    $session->forceFill([
        'uuid' => (string) Str::uuid(),
        'user_id' => $user->getKey(),
        'status' => $status,
        'percent' => $percent,
    ])->save();
}

beforeEach(function (): void {
    $this->student = User::factory()->create();
    $this->heart = Organ::factory()->published()->create(['slug' => 'heart']);
    $this->lungs = Organ::factory()->published()->create(['slug' => 'lungs']);
});

it('reports accuracy per organ from the student\'s own attempts', function (): void {
    $heartQuestion = Question::factory()->published()->for($this->heart)->create();
    $lungQuestion = Question::factory()->published()->for($this->lungs)->create();

    Attempt::factory()->count(3)->for($this->student)->for($heartQuestion)->create(['is_correct' => true]);
    Attempt::factory()->for($this->student)->for($heartQuestion)->create(['is_correct' => false]);
    Attempt::factory()->for($this->student)->for($lungQuestion)->create(['is_correct' => false]);

    // Someone else's perfect record must not leak into this student's figure.
    Attempt::factory()->count(5)->for(User::factory())->for($lungQuestion)->create(['is_correct' => true]);

    $stats = app(QuizStatsService::class)->forUser($this->student);

    expect($stats['heart']->answered)->toBe(4)
        ->and($stats['heart']->correct)->toBe(3)
        ->and($stats['heart']->accuracy)->toBe(75)
        ->and($stats['lungs']->accuracy)->toBe(0)
        ->and($stats['lungs']->answered)->toBe(1);
});

it('leaves out organs the student has never answered on', function (): void {
    expect(app(QuizStatsService::class)->forUser($this->student))->toBe([]);
});

it('ignores mission-step attempts, which have no question', function (): void {
    Attempt::factory()->for($this->student)->create(['question_id' => null, 'is_correct' => true]);

    expect(app(QuizStatsService::class)->forUser($this->student))->toBe([]);
});

it('takes the best submitted organ exam into account', function (): void {
    $question = Question::factory()->published()->for($this->heart)->create();
    Attempt::factory()->for($this->student)->for($question)->create(['is_correct' => false]);

    statsSession($this->student, 'heart', 64.5);
    statsSession($this->student, 'heart', 88.0);
    statsSession($this->student, 'heart', 99.0, AssessmentStatus::InProgress);
    statsSession(User::factory()->create(), 'heart', 100.0);
    statsSession($this->student, 'lungs', 40.0);

    $stats = app(QuizStatsService::class)->forUser($this->student);

    expect($stats['heart']->accuracy)->toBe(0)
        ->and($stats['heart']->bestExamPercent)->toBe(88)
        ->and($stats['heart']->bestAccuracy())->toBe(88)
        ->and($stats['lungs']->answered)->toBe(0)
        ->and($stats['lungs']->accuracy)->toBeNull()
        ->and($stats['lungs']->bestAccuracy())->toBe(40);
});

it('hands the quiz picker the student\'s stats keyed by organ slug', function (): void {
    $question = Question::factory()->published()->for($this->heart)->create();
    QuestionOption::factory()->correct()->for($question)->create();
    Attempt::factory()->for($this->student)->for($question)->create(['is_correct' => true]);

    $this->actingAs($this->student)
        ->get('/quizzes')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Quiz/Index', false)
            ->where('stats.heart.accuracy', 100)
            ->where('stats.heart.bestAccuracy', 100)
            ->where('stats.heart.answered', 1)
            ->missing('stats.lungs')
        );
});
