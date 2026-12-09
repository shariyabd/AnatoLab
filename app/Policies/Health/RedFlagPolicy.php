<?php

declare(strict_types=1);

namespace App\Policies\Health;

use App\Models\RedFlag;
use App\Models\User;

/**
 * Who may edit and approve red flags (handover 36). Approval is admin-only.
 */
final class RedFlagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, RedFlag $flag): bool
    {
        return $user->isAdmin();
    }

    public function approve(User $user, RedFlag $flag): bool
    {
        return $user->isAdmin();
    }
}
