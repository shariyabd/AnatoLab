<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Voice\RecordVoiceTurnRequest;
use App\Http\Requests\Voice\SpeakRequest;
use App\Http\Requests\Voice\TranscribeRequest;
use App\Http\Requests\Voice\UpdateVoicePreferencesRequest;
use App\Http\Requests\Voice\VoicePreferencesRequest;
use App\Http\Resources\Voice\TranscriptResource;
use App\Http\Resources\Voice\VoicePreferenceResource;
use App\Services\Voice\VoicePreferenceService;
use App\Services\Voice\VoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The voice tutor's endpoints (handover 23).
 *
 * Services are injected per method: the speech adapters are resolved only by
 * the two speech endpoints, so a misconfigured adapter cannot break settings.
 * Browser mode is refused (409 `useBrowser`) by the speech requests
 * themselves, before any upload is read.
 */
final class VoiceController extends Controller
{
    public function transcribe(TranscribeRequest $request, VoiceService $voice): TranscriptResource
    {
        return new TranscriptResource($voice->transcribe(
            user: $request->learner(),
            audio: $request->audio(),
            locale: $request->speechLocale(),
        ));
    }

    public function speak(SpeakRequest $request, VoiceService $voice): BinaryFileResponse|JsonResponse
    {
        $audio = $voice->synthesize(
            user: $request->learner(),
            text: $request->text(),
            locale: $request->speechLocale(),
            voice: $request->voiceSpec(),
        );

        if ($audio->path === null || ! is_file($audio->path)) {
            // No server voice produced anything: the browser reads it instead.
            return response()->json(['data' => ['useBrowser' => true, 'offline' => $audio->offline]], 409);
        }

        return response()
            ->file($audio->path, ['Content-Type' => $audio->mime, 'Cache-Control' => 'no-store'])
            ->deleteFileAfterSend();
    }

    public function showPreferences(VoicePreferencesRequest $request, VoicePreferenceService $preferences): VoicePreferenceResource
    {
        return new VoicePreferenceResource($preferences->forUser($request->learner()));
    }

    public function updatePreferences(UpdateVoicePreferencesRequest $request, VoicePreferenceService $preferences): VoicePreferenceResource
    {
        return new VoicePreferenceResource($preferences->update($request->learner(), $request->changes()));
    }

    public function recordTurn(RecordVoiceTurnRequest $request, VoiceService $voice): Response
    {
        $voice->recordTurn($request->learner(), $request->mode(), App::getLocale());

        return response()->noContent();
    }
}
