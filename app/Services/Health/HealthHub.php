<?php

declare(strict_types=1);

namespace App\Services\Health;

/**
 * Everything a health hub shows for one organ (and optionally one structure),
 * for one audience, in one locale (handover 36; consumed by handover 38).
 *
 * Plain values only, so it caches cleanly. `legacy` carries the pre-existing
 * organ story and conditions, each labelled with its review status
 * (`unreviewed` for content written before the review workflow).
 */
final readonly class HealthHub
{
    /**
     * @param  array{id: int, slug: string, name: string}  $organ
     * @param  array{id: int, slug: string, name: string}|null  $structure
     * @param  list<HealthHubSection>  $sections
     * @param  array{story: array<string, mixed>|null, conditions: list<array<string, mixed>>}  $legacy
     */
    public function __construct(
        public array $organ,
        public ?array $structure,
        public array $sections,
        public array $legacy,
        public string $disclaimerKey,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'organ' => $this->organ,
            'structure' => $this->structure,
            'sections' => array_map(static fn (HealthHubSection $s): array => $s->toArray(), $this->sections),
            'legacy' => $this->legacy,
            'disclaimerKey' => $this->disclaimerKey,
        ];
    }
}
