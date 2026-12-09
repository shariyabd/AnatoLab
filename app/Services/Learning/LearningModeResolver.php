<?php

declare(strict_types=1);

namespace App\Services\Learning;

use App\Enums\EducationLevel;
use App\Enums\LearningMode;
use App\Enums\NarratorPersona;
use App\Models\User;

/**
 * The learning mode a user is in (handover 24) — the one place other
 * handovers ask, so the education-level fallback is written down once.
 */
final class LearningModeResolver
{
    /**
     * The explicit choice wins; otherwise the mode follows the education
     * level given at registration.
     */
    public function for(User $user): LearningMode
    {
        $explicit = self::loaded($user, 'learning_mode') ? $user->learning_mode : null;

        if ($explicit instanceof LearningMode) {
            return $explicit;
        }

        return match ($user->education_level) {
            EducationLevel::MiddleSchool => LearningMode::Explorer,
            EducationLevel::HighSchool => LearningMode::Student,
            EducationLevel::Advanced => LearningMode::Advanced,
        };
    }

    /**
     * Default difficulty (1–3) for when a user has no explicit preference —
     * used by handover 26. Explorer 1, Student 2, Advanced 3.
     */
    public function defaultDifficulty(User $user): int
    {
        return match ($this->for($user)) {
            LearningMode::Explorer => 1,
            LearningMode::Student => 2,
            LearningMode::Advanced => 3,
        };
    }

    /**
     * The Inertia shared prop `learningMode`. A guest sees the default
     * product (student, no narrator).
     *
     * @return array{mode: string, narrator: string}
     */
    public function sharedProp(?User $user): array
    {
        if (! $user instanceof User) {
            return ['mode' => LearningMode::Student->value, 'narrator' => NarratorPersona::None->value];
        }

        return [
            'mode' => $this->for($user)->value,
            'narrator' => $this->narrator($user)->value,
        ];
    }

    /**
     * True when the user picked a mode rather than following their level.
     */
    public function hasExplicitMode(User $user): bool
    {
        return self::loaded($user, 'learning_mode') && $user->learning_mode instanceof LearningMode;
    }

    /**
     * The chosen narrator; none when unset.
     */
    public function narrator(User $user): NarratorPersona
    {
        return (self::loaded($user, 'narrator') ? $user->narrator : null) ?? NarratorPersona::None;
    }

    /**
     * A model built in memory (a factory `create()`, a partial select) has no
     * key for a column it never set; strict mode would throw on reading it.
     * Unset means "not chosen", which is exactly the fallback.
     */
    private static function loaded(User $user, string $column): bool
    {
        return array_key_exists($column, $user->getAttributes());
    }
}
