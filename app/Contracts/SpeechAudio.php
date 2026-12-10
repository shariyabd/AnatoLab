<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Audio produced by a TextToSpeechInterface.
 *
 * @param  string|null  $path  a temporary file the caller streams and then
 *                             deletes; null when nothing was synthesised
 * @param  string  $mime  the audio's content type
 * @param  bool  $offline  true when no synthesiser ran (the null adapter)
 */
final readonly class SpeechAudio
{
    public function __construct(public ?string $path, public string $mime, public bool $offline) {}
}
