<?php

declare(strict_types=1);

namespace App\Infrastructure\Voice;

use App\Contracts\SpeechToTextInterface;
use App\Contracts\Transcript;

/**
 * The offline recogniser (handover 23): hears nothing, and says so.
 *
 * `VOICE_PROVIDER=null` installations, and the test suite, run this. The
 * client sees `source: "offline"` with empty text and keeps using the
 * keyboard; it never pretends to have understood.
 */
final class NullSpeechToText implements SpeechToTextInterface
{
    public function transcribe(string $audioPath, string $locale): Transcript
    {
        return new Transcript(text: '', confidence: null, offline: true);
    }
}
