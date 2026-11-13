<?php

declare(strict_types=1);

namespace App\Services\I18n;

use App\Models\User;
use App\Support\I18n\Locale;

/**
 * Persists a student's interface language (handover 19, contract C3).
 *
 * The session and cookie a guest's choice lives in are HTTP state, so the
 * controller writes those; this is only the durable part, which is why it
 * takes the User rather than finding one (invariant 1).
 */
final class LocalePreferenceService
{
    public function remember(User $user, Locale $locale): void
    {
        // Raw read: a User built in memory may not carry the column yet.
        if (($user->getAttributes()['locale'] ?? null) === $locale->value) {
            return;
        }

        $user->locale = $locale;
        $user->save();
    }
}
