<?php

declare(strict_types=1);

namespace App\Services\Voice;

use App\Models\VoicePreference;

/**
 * A learner's voice settings as the service and API see them (handover 23).
 */
final readonly class VoicePreferenceData
{
    public function __construct(
        public ?string $voiceUri = null,
        public ?string $gender = null,
        public float $rate = 1.0,
        public string $mode = 'toggle',
        public bool $autoRead = false,
    ) {}

    public static function fromModel(VoicePreference $preference): self
    {
        return new self(
            voiceUri: $preference->voice_uri,
            gender: $preference->gender,
            rate: (float) $preference->rate,
            mode: $preference->mode,
            autoRead: $preference->auto_read,
        );
    }

    /**
     * These settings with any of `$changes` laid over them.
     *
     * @param  array{voiceUri?: string|null, gender?: string|null, rate?: float, mode?: string, autoRead?: bool}  $changes
     */
    public function with(array $changes): self
    {
        return new self(
            voiceUri: array_key_exists('voiceUri', $changes) ? $changes['voiceUri'] : $this->voiceUri,
            gender: array_key_exists('gender', $changes) ? $changes['gender'] : $this->gender,
            rate: $changes['rate'] ?? $this->rate,
            mode: $changes['mode'] ?? $this->mode,
            autoRead: $changes['autoRead'] ?? $this->autoRead,
        );
    }

    /**
     * @return array{voiceUri: string|null, gender: string|null, rate: float, mode: string, autoRead: bool}
     */
    public function toArray(): array
    {
        return [
            'voiceUri' => $this->voiceUri,
            'gender' => $this->gender,
            'rate' => $this->rate,
            'mode' => $this->mode,
            'autoRead' => $this->autoRead,
        ];
    }
}
