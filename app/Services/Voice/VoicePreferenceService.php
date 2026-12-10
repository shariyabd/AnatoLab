<?php

declare(strict_types=1);

namespace App\Services\Voice;

use App\Models\User;
use App\Models\VoicePreference;

/**
 * Reads and saves voice settings (handover 23).
 *
 * Takes the User as an argument (invariant 1). A learner with no saved row
 * gets the defaults without one being written: reading settings is not
 * consent to store any.
 */
final class VoicePreferenceService
{
    public function forUser(User $user): VoicePreferenceData
    {
        $preference = VoicePreference::query()->where('user_id', $user->getKey())->first();

        return $preference === null ? new VoicePreferenceData : VoicePreferenceData::fromModel($preference);
    }

    /**
     * Lay `$changes` over the learner's current settings and save them.
     *
     * @param  array{voiceUri?: string|null, gender?: string|null, rate?: float, mode?: string, autoRead?: bool}  $changes
     */
    public function update(User $user, array $changes): VoicePreferenceData
    {
        $next = $this->forUser($user)->with($changes);

        VoicePreference::query()->updateOrCreate(
            ['user_id' => $user->getKey()],
            [
                'voice_uri' => $next->voiceUri,
                'gender' => $next->gender,
                'rate' => number_format($next->rate, 2, '.', ''),
                'mode' => $next->mode,
                'auto_read' => $next->autoRead,
            ],
        );

        return $next;
    }
}
