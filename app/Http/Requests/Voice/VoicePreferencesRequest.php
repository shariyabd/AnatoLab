<?php

declare(strict_types=1);

namespace App\Http\Requests\Voice;

/**
 * GET /api/v1/voice/preferences (handover 23). No input.
 */
final class VoicePreferencesRequest extends VoiceRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
