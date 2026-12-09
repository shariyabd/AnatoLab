<?php

declare(strict_types=1);

namespace App\Services\Health;

/**
 * The emergency number for a region — or, when no human has verified one,
 * no number and the generic "contact your local emergency services" text.
 */
final readonly class EmergencyContact
{
    public function __construct(
        public ?string $number,
        public string $label,
        public bool $verified,
    ) {}

    /**
     * @return array{number: string|null, label: string, verified: bool}
     */
    public function toArray(): array
    {
        return ['number' => $this->number, 'label' => $this->label, 'verified' => $this->verified];
    }
}
