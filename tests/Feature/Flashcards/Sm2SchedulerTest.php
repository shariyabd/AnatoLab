<?php

declare(strict_types=1);

use App\Enums\FlashcardGrade;
use App\Services\Progress\FlashcardSchedule;
use App\Services\Progress\Sm2Scheduler;
use Carbon\CarbonImmutable;

/*
| The SM-2 scheduler is pure, so its rules are a table (contract C4).
*/

function sm2At(): CarbonImmutable
{
    return CarbonImmutable::parse('2026-09-25 09:00:00');
}

function sm2State(float $ease = 2.5, int $interval = 0, int $reps = 0, int $lapses = 0): FlashcardSchedule
{
    return new FlashcardSchedule($ease, $interval, $reps, $lapses, sm2At());
}

beforeEach(function (): void {
    $this->scheduler = new Sm2Scheduler;
});

it('starts a card at the default ease, due at the moment given', function (): void {
    $initial = $this->scheduler->initial(sm2At());

    expect($initial->ease)->toBe(2.5)
        ->and($initial->intervalDays)->toBe(0)
        ->and($initial->repetitions)->toBe(0)
        ->and($initial->dueAt->equalTo(sm2At()))->toBeTrue();
});

it('resets repetitions and interval on again, and brings the card back in ten minutes', function (): void {
    $next = $this->scheduler->review(sm2State(ease: 2.5, interval: 15, reps: 4, lapses: 1), FlashcardGrade::Again, sm2At());

    expect($next->repetitions)->toBe(0)
        ->and($next->intervalDays)->toBe(0)
        ->and($next->lapses)->toBe(2)
        ->and($next->ease)->toBe(2.3)
        ->and($next->secondsFrom(sm2At()))->toBe(600);
});

it('schedules the first successful reviews by grade', function (FlashcardGrade $grade, int $days): void {
    $next = $this->scheduler->review(sm2State(), $grade, sm2At());

    expect($next->intervalDays)->toBe($days)
        ->and($next->repetitions)->toBe(1)
        ->and($next->dueAt->equalTo(sm2At()->addDays($days)))->toBeTrue();
})->with([
    'hard' => [FlashcardGrade::Hard, 1],
    'good' => [FlashcardGrade::Good, 1],
    'easy' => [FlashcardGrade::Easy, 4],
]);

it('schedules the second successful review by grade', function (FlashcardGrade $grade, int $days): void {
    expect($this->scheduler->review(sm2State(interval: 1, reps: 1), $grade, sm2At())->intervalDays)->toBe($days);
})->with([
    'hard' => [FlashcardGrade::Hard, 3],
    'good' => [FlashcardGrade::Good, 6],
    'easy' => [FlashcardGrade::Easy, 8],
]);

it('grows a mature interval by grade', function (FlashcardGrade $grade, int $days, float $ease): void {
    $next = $this->scheduler->review(sm2State(ease: 2.5, interval: 10, reps: 3), $grade, sm2At());

    expect($next->intervalDays)->toBe($days)
        ->and($next->ease)->toBe($ease)
        ->and($next->repetitions)->toBe(4);
})->with([
    'hard: × 1.2, ease − 0.15' => [FlashcardGrade::Hard, 12, 2.35],
    'good: × ease, ease unchanged' => [FlashcardGrade::Good, 25, 2.5],
    'easy: × ease × 1.3, ease + 0.15' => [FlashcardGrade::Easy, 33, 2.65],
]);

it('orders the four grades: again < hard < good < easy', function (): void {
    $preview = $this->scheduler->preview(sm2State(ease: 2.5, interval: 10, reps: 3), sm2At());

    expect($preview['again']->secondsFrom(sm2At()))->toBeLessThan($preview['hard']->secondsFrom(sm2At()))
        ->and($preview['hard']->intervalDays)->toBeLessThan($preview['good']->intervalDays)
        ->and($preview['good']->intervalDays)->toBeLessThan($preview['easy']->intervalDays);
});

it('never lets ease fall below 1.3', function (): void {
    $state = sm2State(ease: 1.4, interval: 5, reps: 3);

    foreach (range(1, 5) as $ignored) {
        $state = $this->scheduler->review($state, FlashcardGrade::Again, sm2At());
    }

    expect($state->ease)->toBe(1.3);

    expect($this->scheduler->review(sm2State(ease: 1.35, interval: 5, reps: 3), FlashcardGrade::Hard, sm2At())->ease)
        ->toBe(1.3);
});

it('caps ease so a run of easy answers cannot hide a card for a year', function (): void {
    expect($this->scheduler->review(sm2State(ease: 3.45, interval: 5, reps: 3), FlashcardGrade::Easy, sm2At())->ease)
        ->toBe(3.5);
});

it('always grows the interval on good even when rounding would not', function (): void {
    // 1 day × 1.3 rounds to 1; good must still move the card forward.
    expect($this->scheduler->review(sm2State(ease: 1.3, interval: 1, reps: 2), FlashcardGrade::Good, sm2At())->intervalDays)
        ->toBe(2);
});

it('never shortens the interval on hard', function (): void {
    expect($this->scheduler->review(sm2State(ease: 1.3, interval: 1, reps: 2), FlashcardGrade::Hard, sm2At())->intervalDays)
        ->toBe(1);
});

it('relearns from the first step after a lapse', function (): void {
    $lapsed = $this->scheduler->review(sm2State(interval: 30, reps: 5), FlashcardGrade::Again, sm2At());
    $next = $this->scheduler->review($lapsed, FlashcardGrade::Good, sm2At());

    expect($next->intervalDays)->toBe(1)->and($next->repetitions)->toBe(1);
});
