<?php

declare(strict_types=1);

namespace App\Http\Requests\Voice;

use App\Contracts\VoiceSpec;
use App\Models\VoicePreference;
use App\Support\I18n\Locale;
use Illuminate\Validation\Rule;

/**
 * POST /api/v1/voice/speak (handover 23): text to read, and how.
 */
final class SpeakRequest extends ServerSpeechRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'text' => ['required', 'string', 'max:'.(int) config('voice.max_speak_characters', 1200)],
            'locale' => ['required', 'string', Rule::in(Locale::values())],
            'voice_id' => ['sometimes', 'nullable', 'string', 'max:255'],
            'gender' => ['sometimes', 'nullable', 'string', Rule::in(VoicePreference::GENDERS)],
            'rate' => ['sometimes', 'nullable', 'numeric', 'between:'.VoicePreference::MIN_RATE.','.VoicePreference::MAX_RATE],
        ];
    }

    public function text(): string
    {
        return trim((string) $this->validated('text'));
    }

    public function voiceSpec(): VoiceSpec
    {
        $voiceId = $this->validated('voice_id');
        $gender = $this->validated('gender');
        $rate = $this->validated('rate');

        return new VoiceSpec(
            voiceId: is_string($voiceId) && $voiceId !== '' ? $voiceId : null,
            gender: is_string($gender) && $gender !== 'any' ? $gender : null,
            rate: is_numeric($rate) ? (float) $rate : 1.0,
        );
    }
}
