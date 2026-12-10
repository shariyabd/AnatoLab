<?php

declare(strict_types=1);

namespace App\Http\Requests\Voice;

use App\Services\Voice\VoiceProviderName;
use App\Support\I18n\Locale;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * The two server speech endpoints (handover 23).
 *
 * In browser mode the server takes no audio and makes none, so the request is
 * refused with 409 `{data:{useBrowser:true}}` before anything is validated or
 * stored — the client then keeps to the browser's own speech.
 */
abstract class ServerSpeechRequest extends VoiceRequest
{
    protected function prepareForValidation(): void
    {
        if (VoiceProviderName::usesBrowser()) {
            throw new HttpResponseException(response()->json(['data' => ['useBrowser' => true]], 409));
        }
    }

    public function speechLocale(): string
    {
        return (Locale::fromLoose($this->validated('locale')) ?? Locale::default())->value;
    }
}
