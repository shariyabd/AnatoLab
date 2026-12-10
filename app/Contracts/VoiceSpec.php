<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Which voice a TextToSpeechInterface should use.
 *
 * @param  string|null  $voiceId  an adapter-specific voice id, or null for its default
 * @param  string|null  $gender  `female`, `male` or null for any
 * @param  float  $rate  speaking rate, 1.0 normal
 */
final readonly class VoiceSpec
{
    public function __construct(public ?string $voiceId, public ?string $gender, public float $rate = 1.0) {}
}
