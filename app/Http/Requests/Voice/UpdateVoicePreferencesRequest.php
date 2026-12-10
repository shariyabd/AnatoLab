<?php

declare(strict_types=1);

namespace App\Http\Requests\Voice;

use App\Models\VoicePreference;
use Illuminate\Validation\Rule;

/**
 * PUT /api/v1/voice/preferences (handover 23). Every key is optional; the
 * ones sent replace the saved values.
 */
final class UpdateVoicePreferencesRequest extends VoiceRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'voiceUri' => ['sometimes', 'nullable', 'string', 'max:255'],
            'gender' => ['sometimes', 'nullable', 'string', Rule::in(VoicePreference::GENDERS)],
            'rate' => ['sometimes', 'numeric', 'between:'.VoicePreference::MIN_RATE.','.VoicePreference::MAX_RATE],
            'mode' => ['sometimes', 'string', Rule::in(VoicePreference::MODES)],
            'autoRead' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * The validated changes, typed.
     *
     * @return array{voiceUri?: string|null, gender?: string|null, rate?: float, mode?: string, autoRead?: bool}
     */
    public function changes(): array
    {
        $validated = $this->validated();
        $changes = [];

        if (array_key_exists('voiceUri', $validated)) {
            $changes['voiceUri'] = is_string($validated['voiceUri']) && $validated['voiceUri'] !== '' ? $validated['voiceUri'] : null;
        }

        if (array_key_exists('gender', $validated)) {
            $changes['gender'] = is_string($validated['gender']) ? $validated['gender'] : null;
        }

        if (array_key_exists('rate', $validated) && is_numeric($validated['rate'])) {
            $changes['rate'] = round((float) $validated['rate'], 2);
        }

        if (array_key_exists('mode', $validated) && is_string($validated['mode'])) {
            $changes['mode'] = $validated['mode'];
        }

        if (array_key_exists('autoRead', $validated)) {
            $changes['autoRead'] = (bool) $validated['autoRead'];
        }

        return $changes;
    }
}
