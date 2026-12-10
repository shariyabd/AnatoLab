<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Speech to text on the server (handover 23, Final PRD §15).
 *
 * Browser Web Speech is the default and never reaches this interface. It
 * exists so a local, open-source or free-tier recogniser can be plugged in
 * later as an environment change (VOICE_PROVIDER), the same way
 * AIProviderInterface makes the language model swappable.
 *
 * Takes a path to a temporary audio file the caller owns and deletes;
 * implementations read it and must not keep, move or upload it anywhere else.
 */
interface SpeechToTextInterface
{
    /**
     * @param  string  $audioPath  absolute path to a short webm/ogg/wav clip
     * @param  string  $locale  the app locale the student speaks (`en`, `bn`)
     */
    public function transcribe(string $audioPath, string $locale): Transcript;
}
