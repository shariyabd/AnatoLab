<?php

declare(strict_types=1);

use App\Enums\AssessmentMode;
use App\Enums\AssessmentScope;
use App\Enums\AssessmentStatus;
use App\Enums\LessonProgressStatus;
use App\Models\Achievement;
use App\Models\AssessmentSession;
use App\Models\Attempt;
use App\Models\Certificate;
use App\Models\ExamIntegrityEvent;
use App\Models\FlashcardCard;
use App\Models\LearningEvent;
use App\Models\LessonProgress;
use App\Models\User;
use App\Models\UserAchievement;
use App\Services\Progress\AnalyticsService;
use App\Services\Progress\FlashcardService;
use App\Services\Progress\GamificationService;
use App\Services\Progress\ProgressService;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ShowcaseDemoSeeder;
use Illuminate\Support\Facades\Hash;

/*
| The showcase learner: the full DatabaseSeeder on an in-memory database, then
| what the dashboard, the exam pages and the review deck will read.
*/

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->student = User::query()->where('email', ShowcaseDemoSeeder::STUDENT_EMAIL)->sole();
    $this->now = CarbonImmutable::now();
});

it('gives the demo student five weeks of consistent history', function (): void {
    $student = $this->student;

    // Lessons: several finished, one under way.
    $progress = LessonProgress::query()->where('user_id', $student->id)->get();
    expect($progress->where('status', LessonProgressStatus::Completed))->toHaveCount(5)
        ->and($progress->where('status', LessonProgressStatus::InProgress))->toHaveCount(1)
        ->and($progress->firstWhere('status', LessonProgressStatus::InProgress)->progress_percent)
        ->toBeGreaterThan(0)->toBeLessThan(100);

    // A few hundred graded answers across most organs.
    $attempts = Attempt::query()->where('user_id', $student->id)->with('question')->get();
    expect($attempts->count())->toBeGreaterThanOrEqual(200)->toBeLessThanOrEqual(500)
        ->and($attempts->pluck('question.organ_id')->unique()->count())->toBeGreaterThanOrEqual(7);

    // Accuracy improves: the first fortnight is clearly below the last.
    $start = $this->now->subDays(36)->startOfDay();
    $early = $attempts->filter(fn (Attempt $a) => $a->created_at->lessThan($start->addDays(14)));
    $late = $attempts->filter(fn (Attempt $a) => $a->created_at->greaterThanOrEqualTo($this->now->subDays(14)->startOfDay()));
    $rate = fn ($set) => $set->where('is_correct', true)->count() / max(1, $set->count());
    expect($rate($late) - $rate($early))->toBeGreaterThan(0.1);

    // Two clear weak structures, answered and mostly missed.
    $weak = app(ProgressService::class)->weakStructures($student);
    expect(count($weak))->toBeGreaterThanOrEqual(2);

    // A lively heatmap: activity across most of the twelve weeks.
    $heatmap = app(AnalyticsService::class)->activityHeatmap($student, $this->now);
    $activeDays = collect($heatmap)->where('count', '>', 0);
    expect($activeDays->count())->toBeGreaterThanOrEqual(35)
        ->and($activeDays->first()['date'])->toBeLessThan($this->now->subWeeks(6)->toDateString());

    // A six-day streak ending today.
    expect(app(GamificationService::class)->streakDays($student, $this->now))->toBe(6);

    // Nothing dated in the future.
    expect(LearningEvent::query()->where('user_id', $student->id)->max('occurred_at'))
        ->toBeLessThanOrEqual($this->now->toDateTimeString());
});

it('seeds a flashcard deck with cards due today', function (): void {
    $stats = app(FlashcardService::class)->stats($this->student, $this->now);

    expect($stats->total)->toBe(25)
        ->and($stats->due)->toBe(8)
        ->and(FlashcardCard::query()->where('user_id', $this->student->id)->where('lapses', '>', 0)->count())->toBe(1);
});

it('seeds three submitted sessions, one a passed proctored exam with a certificate', function (): void {
    $sessions = AssessmentSession::query()->where('user_id', $this->student->id)->get();

    expect($sessions)->toHaveCount(3)
        ->and($sessions->every(fn (AssessmentSession $s) => $s->status === AssessmentStatus::Submitted))->toBeTrue();

    $exam = $sessions->firstWhere('mode', AssessmentMode::Exam);
    expect($exam->proctored)->toBeTrue()
        ->and($exam->passed)->toBeTrue()
        ->and($exam->flagged)->toBeFalse()
        ->and($exam->max_score)->toBeGreaterThanOrEqual(10)
        ->and($exam->submitted_at->greaterThan($exam->started_at))->toBeTrue()
        ->and(ExamIntegrityEvent::query()->where('assessment_session_id', $exam->id)->count())->toBe(3);

    $certificate = Certificate::query()->where('user_id', $this->student->id)->sole();
    expect($certificate->assessment_session_id)->toBe($exam->id)
        ->and($certificate->holder_name)->toBe('Demo Student');

    expect($sessions->where('scope_type', AssessmentScope::Ai))->toHaveCount(1)
        ->and($sessions->where('mode', AssessmentMode::Practice))->toHaveCount(2);

    // The pages render for it.
    $this->actingAs($this->student)
        ->get("/exams/{$exam->uuid}/result")->assertOk();
    $this->get("/certificates/{$certificate->code}")->assertOk();
});

it('earns achievements and XP consistent with the ledger', function (): void {
    $student = $this->student->refresh();
    $gamification = app(GamificationService::class);

    $earned = UserAchievement::query()->where('user_id', $student->id)
        ->with('achievement')->get()->pluck('achievement.slug');

    expect($earned)->toContain('exam-ready', 'certified', 'scholar', 'first-steps', 'cartographer', 'week-warrior')
        ->and($earned->count())->toBeLessThan(Achievement::query()->count())
        ->and($student->xp)->toBe($gamification->calculateXp($student))
        ->and($student->level)->toBe($gamification->levelFor($student->xp))
        ->and($student->level)->toBeGreaterThan(1);

    // Badges carry the day they were really earned, not all "just now".
    expect(UserAchievement::query()->where('user_id', $student->id)->pluck('earned_at')
        ->map(fn ($at) => CarbonImmutable::parse((string) $at)->toDateString())->unique()->count())
        ->toBeGreaterThan(3);
});

it('creates an untouched account for onboarding', function (): void {
    $new = User::query()->where('email', ShowcaseDemoSeeder::NEW_STUDENT_EMAIL)->sole();

    expect(Hash::check('password', $new->password))->toBeTrue()
        ->and($new->isAdmin())->toBeFalse()
        ->and(Attempt::query()->where('user_id', $new->id)->exists())->toBeFalse()
        ->and(LearningEvent::query()->where('user_id', $new->id)->exists())->toBeFalse();

    $this->post('/login', ['email' => $new->email, 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($new);
});

it('is idempotent', function (): void {
    $counts = fn () => [
        Attempt::query()->count(),
        LearningEvent::query()->count(),
        AssessmentSession::query()->count(),
        Certificate::query()->count(),
        FlashcardCard::query()->count(),
        UserAchievement::query()->count(),
        User::query()->count(),
    ];

    $before = $counts();
    $this->seed(ShowcaseDemoSeeder::class);

    expect($counts())->toBe($before);
});
