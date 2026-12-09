<?php

declare(strict_types=1);

namespace App\Services\Health;

use App\Enums\ReviewStatus;
use App\Models\HealthStatement;
use App\Models\RedFlag;
use App\Models\User;

/**
 * The human review workflow for health content (handover 36).
 *
 *     draft ──submit──▶ in_review ──approve──▶ approved
 *       ▲                   │                     │
 *       └──────reject───────┘                     │
 *     (any but retired) ──────retire─────────▶ retired
 *
 * Every other move throws InvalidReviewTransition. Approval is a human
 * action: the approver is a typed User who must be an administrator, and
 * notes are required. Editing approved content (HealthEditorService) sends it
 * back to draft with `content_version` + 1, so what a learner sees is always
 * exactly what a human approved.
 */
final class HealthReviewService
{
    public function submit(HealthStatement $statement, User $by): void
    {
        $this->guard($statement->review_status, [ReviewStatus::Draft], 'submit');

        $statement->review_status = ReviewStatus::InReview;
        $statement->save();
    }

    public function approve(HealthStatement $statement, User $admin, string $notes): void
    {
        $this->guardAdmin($admin, 'approve');
        $this->guard($statement->review_status, [ReviewStatus::InReview], 'approve');
        $notes = $this->requireNotes($notes);

        $statement->review_status = ReviewStatus::Approved;
        $statement->reviewed_at = now();
        $statement->reviewed_by = $admin->id;
        $statement->review_notes = $notes;
        $statement->approved_body = $statement->body;
        $statement->save();
    }

    public function reject(HealthStatement $statement, User $admin, string $notes): void
    {
        $this->guardAdmin($admin, 'reject');
        $this->guard($statement->review_status, [ReviewStatus::InReview], 'reject');

        $statement->review_status = ReviewStatus::Draft;
        $statement->review_notes = $this->requireNotes($notes);
        $statement->save();
    }

    public function retire(HealthStatement $statement, User $admin): void
    {
        $this->guardAdmin($admin, 'retire');
        $this->guard($statement->review_status, [ReviewStatus::Draft, ReviewStatus::InReview, ReviewStatus::Approved], 'retire');

        $statement->review_status = ReviewStatus::Retired;
        $statement->save();
    }

    /**
     * Red flags have a single review step: an administrator approves a draft.
     */
    public function approveRedFlag(RedFlag $flag, User $admin): void
    {
        $this->guardAdmin($admin, 'approve');
        $this->guard($flag->review_status, [ReviewStatus::Draft, ReviewStatus::InReview], 'approve');

        $flag->review_status = ReviewStatus::Approved;
        $flag->save();
    }

    /**
     * @param  list<ReviewStatus>  $allowed
     */
    private function guard(ReviewStatus $from, array $allowed, string $action): void
    {
        if (! in_array($from, $allowed, strict: true)) {
            throw InvalidReviewTransition::from($from, $action);
        }
    }

    private function guardAdmin(User $user, string $action): void
    {
        if (! $user->isAdmin()) {
            throw InvalidReviewTransition::notAdmin($action);
        }
    }

    private function requireNotes(string $notes): string
    {
        $trimmed = trim($notes);

        if ($trimmed === '') {
            throw InvalidReviewTransition::notesRequired();
        }

        return $trimmed;
    }
}
