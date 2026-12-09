<?php

declare(strict_types=1);

namespace App\Policies\Health;

use App\Models\HealthStatement;
use App\Models\User;

/**
 * Who may review health statements (handover 36).
 *
 * Only an administrator approves. Today every ability is admin-only, so a
 * non-admin can never approve anything — including their own submission —
 * however roles grow later (handover 44 adds teachers). `approve` stays its
 * own ability so an authorization audit sees the human-approval control as
 * one line (final PRD program §2 rule 8).
 */
final class HealthStatementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, HealthStatement $statement): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, HealthStatement $statement): bool
    {
        return $user->isAdmin();
    }

    public function submit(User $user, HealthStatement $statement): bool
    {
        return $user->isAdmin();
    }

    public function approve(User $user, HealthStatement $statement): bool
    {
        return $user->isAdmin();
    }

    public function reject(User $user, HealthStatement $statement): bool
    {
        return $user->isAdmin();
    }

    public function retire(User $user, HealthStatement $statement): bool
    {
        return $user->isAdmin();
    }
}
