<?php

declare(strict_types=1);

namespace App\Services\Voice;

use App\Contracts\SpeechAudio;
use App\Contracts\SpeechToTextInterface;
use App\Contracts\TextToSpeechInterface;
use App\Contracts\Transcript;
use App\Contracts\VoiceSpec;
use App\Enums\LearningEventType;
use App\Models\User;
use App\Services\Progress\AnalyticsService;
use App\Services\Progress\LearningEventData;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Server speech for the voice tutor (handover 23).
 *
 * Takes the User and locale as arguments and reads no request state
 * (invariant 1); depends on the speech contracts, never an adapter
 * (invariant 2).
 *
 * Uploaded audio is moved to a temporary file only for as long as the
 * recogniser reads it, and deleted on every path — success, empty result or
 * exception. It is never stored.
 */
final class VoiceService
{
    public function __construct(
        private readonly SpeechToTextInterface $stt,
        private readonly TextToSpeechInterface $tts,
        private readonly AnalyticsService $analytics,
    ) {}

    public function transcribe(User $user, UploadedFile $audio, string $locale): Transcript
    {
        $disk = Storage::disk((string) config('voice.temp_disk', 'local'));
        $stored = $disk->putFile((string) config('voice.temp_directory', 'voice-tmp'), $audio);

        if ($stored === false) {
            throw new RuntimeException('The audio clip could not be staged for transcription.');
        }

        try {
            return $this->stt->transcribe($disk->path($stored), $locale);
        } finally {
            $disk->delete($stored);

            // The original upload, too: PHP removes it at the end of the
            // request, but a long-lived worker should not hold it until then.
            $original = $audio->getRealPath();

            if (is_string($original) && $original !== '' && is_file($original)) {
                @unlink($original);
            }
        }
    }

    public function synthesize(User $user, string $text, string $locale, VoiceSpec $voice): SpeechAudio
    {
        return $this->tts->synthesize($text, $locale, $voice);
    }

    /**
     * `voice_turn`, once per question asked by voice.
     *
     * Server-recorded: the events endpoint accepts only client-reportable
     * types, and this is not one. It feeds no score.
     */
    public function recordTurn(User $user, string $mode, string $locale): void
    {
        $this->analytics->record($user, [new LearningEventData(
            type: LearningEventType::VoiceTurn,
            occurredAt: CarbonImmutable::now(),
            payload: ['mode' => $mode, 'locale' => $locale],
        )]);
    }
}
