<?php

declare(strict_types=1);

namespace App\Http\Requests\Voice;

use App\Models\VoicePreference;
use Illuminate\Validation\Rule;

/**
 * POST /api/v1/voice/turns (handover 23): one question was asked by voice.
 *
 * The question itself went through the tutor endpoint like a typed one; this
 * only notes that it was spoken, so `voice_turn` stays server-recorded.
 */
final class RecordVoiceTurnRequest extends VoiceRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', 'string', Rule::in(VoicePreference::MODES)],
        ];
    }

    public function mode(): string
    {
        return (string) $this->validated('mode');
    }
}
