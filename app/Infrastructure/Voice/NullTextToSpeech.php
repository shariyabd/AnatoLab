<?php

declare(strict_types=1);

namespace App\Infrastructure\Voice;

use App\Contracts\SpeechAudio;
use App\Contracts\TextToSpeechInterface;
use App\Contracts\VoiceSpec;

/**
 * The offline synthesiser (handover 23): produces no audio.
 *
 * The speak endpoint turns a null path into 409 `useBrowser`, so the client
 * falls back to the browser's own voice rather than playing silence.
 */
final class NullTextToSpeech implements TextToSpeechInterface
{
    public function synthesize(string $text, string $locale, VoiceSpec $voice): SpeechAudio
    {
        return new SpeechAudio(path: null, mime: 'audio/mpeg', offline: true);
    }
}
