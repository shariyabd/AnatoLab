<?php

declare(strict_types=1);

namespace App\Http\Resources\Voice;

use App\Services\Voice\VoicePreferenceData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrors VoicePreferences in resources/js/voice/preferences.ts.
 *
 * @property VoicePreferenceData $resource
 */
final class VoicePreferenceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return $this->resource->toArray();
    }
}
