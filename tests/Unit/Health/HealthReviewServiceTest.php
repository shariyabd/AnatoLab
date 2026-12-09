<?php

declare(strict_types=1);

use App\Enums\ReviewStatus;
use App\Models\HealthStatement;
use App\Models\RedFlag;
use App\Models\User;
use App\Services\Health\HealthReviewService;
use App\Services\Health\InvalidReviewTransition;

/*
| Handover 36: the review workflow's transition guard, without HTTP.
*/

beforeEach(function (): void {
    $this->review = new HealthReviewService;
    $this->admin = User::factory()->admin()->create();
    $this->student = User::factory()->create();
});

it('allows only the documented transitions', function (ReviewStatus $from, string $action, ?ReviewStatus $to): void {
    $statement = HealthStatement::factory()->inStatus($from)->create();

    $run = fn () => match ($action) {
        'submit' => $this->review->submit($statement, $this->admin),
        'approve' => $this->review->approve($statement, $this->admin, 'notes'),
        'reject' => $this->review->reject($statement, $this->admin, 'notes'),
        'retire' => $this->review->retire($statement, $this->admin),
    };

    if ($to === null) {
        expect($run)->toThrow(InvalidReviewTransition::class);
        expect($statement->refresh()->review_status)->toBe($from);

        return;
    }

    $run();
    expect($statement->refresh()->review_status)->toBe($to);
})->with([
    [ReviewStatus::Draft, 'submit', ReviewStatus::InReview],
    [ReviewStatus::InReview, 'submit', null],
    [ReviewStatus::Approved, 'submit', null],
    [ReviewStatus::Draft, 'approve', null],
    [ReviewStatus::InReview, 'approve', ReviewStatus::Approved],
    [ReviewStatus::Approved, 'approve', null],
    [ReviewStatus::Retired, 'approve', null],
    [ReviewStatus::Draft, 'reject', null],
    [ReviewStatus::InReview, 'reject', ReviewStatus::Draft],
    [ReviewStatus::Draft, 'retire', ReviewStatus::Retired],
    [ReviewStatus::Approved, 'retire', ReviewStatus::Retired],
    [ReviewStatus::Retired, 'retire', null],
]);

it('lets only an admin approve, reject or retire', function (string $action): void {
    $statement = HealthStatement::factory()->inStatus(ReviewStatus::InReview)->create();

    expect(fn () => match ($action) {
        'approve' => $this->review->approve($statement, $this->student, 'notes'),
        'reject' => $this->review->reject($statement, $this->student, 'notes'),
        'retire' => $this->review->retire($statement, $this->student),
    })->toThrow(InvalidReviewTransition::class);

    expect($statement->refresh()->review_status)->toBe(ReviewStatus::InReview);
})->with(['approve', 'reject', 'retire']);

it('refuses blank approval notes', function (): void {
    $statement = HealthStatement::factory()->inStatus(ReviewStatus::InReview)->create();

    expect(fn () => $this->review->approve($statement, $this->admin, '   '))->toThrow(InvalidReviewTransition::class);
});

it('approves a draft red flag, admin only', function (): void {
    $flag = RedFlag::factory()->create();

    expect(fn () => $this->review->approveRedFlag($flag, $this->student))->toThrow(InvalidReviewTransition::class);

    $this->review->approveRedFlag($flag, $this->admin);

    expect($flag->refresh()->review_status)->toBe(ReviewStatus::Approved)
        ->and(fn () => $this->review->approveRedFlag($flag, $this->admin))->toThrow(InvalidReviewTransition::class);
});
