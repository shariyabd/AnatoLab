<?php

declare(strict_types=1);

namespace App\Policies\Health;

use App\Models\HealthSource;
use App\Models\User;

/**
 * Who may maintain the health source register (handover 36).
 */
final class HealthSourcePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, HealthSource $source): bool
    {
        return $user->isAdmin();
    }
}
