<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * One recognised utterance from a SpeechToTextInterface.
 *
 * @param  string  $text  what was heard; empty when nothing was
 * @param  float|null  $confidence  0..1 where the recogniser reports one
 * @param  bool  $offline  true when no recogniser ran (the null adapter)
 */
final readonly class Transcript
{
    public function __construct(public string $text, public ?float $confidence, public bool $offline) {}
}
