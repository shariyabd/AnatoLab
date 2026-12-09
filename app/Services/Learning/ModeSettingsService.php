<?php

declare(strict_types=1);

namespace App\Services\Learning;

use App\Enums\LearningMode;
use App\Enums\NarratorPersona;
use App\Models\User;

/**
 * Saves a learner's mode and narrator (handover 24). Takes the user and the
 * validated values as arguments — never the request (invariant 1).
 */
final class ModeSettingsService
{
    public function update(User $user, LearningMode $mode, NarratorPersona $narrator): void
    {
        $user->learning_mode = $mode;
        $user->narrator = $narrator;
        $user->save();
    }
}
