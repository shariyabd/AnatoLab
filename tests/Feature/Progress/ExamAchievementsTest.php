<?php

declare(strict_types=1);

use App\Jobs\AwardAchievements;
use App\Jobs\RecalculateMastery;
use App\Models\Achievement;
use App\Models\User;
use App\Models\UserAchievement;
use App\Services\Progress\GamificationService;
use Carbon\CarbonImmutable;
use Database\Seeders\ExamAchievementSeeder;
use Illuminate\Support\Facades\Bus;
use Tests\Support\ExamFixture;

/*
| Exam badges — handover 18 W2-INTEGRATE. "Exam Ready" (first exam passed),
| "Perfect Score" (an exam at 100 %) and "Certified" (first certificate) are
| thresholds over rows AssessmentSessionService grades and issues, awarded by
| the same GamificationService pass every other badge uses, after submit.
*/

beforeEach(function (): void {
    $this->seed(ExamAchievementSeeder::class);
    $this->student = User::factory()->create();
    $this->actingAs($this->student);
    $this->fixture = ExamFixture::organ('heart', mcq: 12, spatial: 0, short: 0);
});

function sitForBadges(object $test, string $mode, int $count, int $right, bool $answerAll = true): void
{
    $id = $test->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => $mode,
        'question_count' => $count,
        'timed' => $mode === 'exam',
    ]))->assertCreated()->json('data.id');

    $asked = collect($test->getJson("/api/v1/assessments/{$id}")->json('data.questions'))->pluck('id');

    foreach ($asked as $index => $questionId) {
        if (! $answerAll && $index >= $right) {
            break;
        }

        $question = collect($test->fixture->all())->firstWhere('id', (int) $questionId);

        $test->postJson("/api/v1/assessments/{$id}/answers", [
            'question_id' => $question->id,
            ...($index < $right ? $test->fixture->rightBody($question) : $test->fixture->wrongBody($question)),
            'time_spent_ms' => 100,
            'hint_used' => false,
        ])->assertOk();
    }

    $test->postJson("/api/v1/assessments/{$id}/submit")->assertOk();
}

/** @return list<string> */
function badgeSlugs(User $student): array
{
    return UserAchievement::query()->forUser($student)->with('achievement')->get()
        ->map(fn (UserAchievement $row): string => $row->achievement->slug)
        ->sort()->values()->all();
}

it('seeds the three exam badges idempotently', function (): void {
    $this->seed(ExamAchievementSeeder::class);

    expect(Achievement::query()->whereIn('slug', ['exam-ready', 'perfect-score', 'certified'])->count())
        ->toBe(3);
});

it('awards Exam Ready, Perfect Score and Certified for a perfect ten-question exam', function (): void {
    sitForBadges($this, 'exam', 10, 10);

    expect(badgeSlugs($this->student))->toBe(['certified', 'exam-ready', 'perfect-score']);
});

it('awards Exam Ready alone for a pass below 100 % on a paper too short to certify', function (): void {
    sitForBadges($this, 'exam', 5, 4);

    expect(badgeSlugs($this->student))->toBe(['exam-ready']);
});

it('awards nothing for a failed exam or a perfect practice round', function (): void {
    sitForBadges($this, 'exam', 10, 3);
    sitForBadges($this, 'practice', 10, 10);

    expect(badgeSlugs($this->student))->toBe([]);
});

it('runs the badge pass on submit even when the paper wrote no attempt', function (): void {
    // Nothing answered: no attempt row, so no RecalculateMastery chain to
    // carry AwardAchievements — submit dispatches it directly instead.
    Bus::fake([AwardAchievements::class, RecalculateMastery::class]);

    sitForBadges($this, 'exam', 5, 0, answerAll: false);

    Bus::assertNotDispatched(RecalculateMastery::class);
    Bus::assertDispatched(AwardAchievements::class);
});

it('shows progress towards the exam badges in the catalogue', function (): void {
    $catalogue = collect(app(GamificationService::class)->catalogue($this->student, CarbonImmutable::now()))
        ->keyBy(fn ($status) => $status->achievement->slug);

    expect($catalogue->keys()->sort()->values()->all())->toBe(['certified', 'exam-ready', 'perfect-score'])
        ->and($catalogue['certified']->earned())->toBeFalse()
        ->and($catalogue['certified']->target)->toBe(1.0);
});
