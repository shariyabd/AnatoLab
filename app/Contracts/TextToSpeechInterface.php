<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Text to speech on the server (handover 23, Final PRD §15).
 *
 * The counterpart of SpeechToTextInterface. Browser speech synthesis is the
 * default; this seam lets a server voice be plugged in later without the
 * tutor knowing which one is speaking.
 */
interface TextToSpeechInterface
{
    /**
     * @param  string  $text  plain text, already capped by the caller
     * @param  string  $locale  the app locale to speak (`en`, `bn`)
     */
    public function synthesize(string $text, string $locale, VoiceSpec $voice): SpeechAudio;
}
