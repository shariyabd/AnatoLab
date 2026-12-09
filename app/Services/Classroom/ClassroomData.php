<?php

declare(strict_types=1);

namespace App\Services\Classroom;

/**
 * The editable fields of a class (handover 44).
 */
final readonly class ClassroomData
{
    public function __construct(
        public string $name,
        public ?string $description = null,
        public bool $joinEnabled = true,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated): self
    {
        $description = isset($validated['description']) ? trim((string) $validated['description']) : '';

        return new self(
            name: trim((string) $validated['name']),
            description: $description === '' ? null : $description,
            joinEnabled: (bool) ($validated['join_enabled'] ?? true),
        );
    }
}
