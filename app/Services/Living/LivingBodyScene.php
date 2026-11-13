<?php

declare(strict_types=1);

namespace App\Services\Living;

use App\Models\Organ;
use Illuminate\Database\Eloquent\Collection;

/**
 * Everything the Living Body page is rendered from.
 *
 * `organs` are the database rows for the organs the body draws — nodes of
 * the `organs` layer, and the organs another layer draws (the skull in the
 * skeleton) — with bodySystem and story loaded and translations preloaded, in
 * name order; `sexes` maps each organs-layer organ's slug to the body it
 * belongs to; `parts` maps a slug to the other-layer nodes it owns; `layers`
 * is the manifest's layer list in panel order.
 */
final readonly class LivingBodyScene
{
    /**
     * @param  Collection<int, Organ>  $organs
     * @param  array<string, 'male'|'female'|null>  $sexes
     * @param  list<array{key: string, url: string, bytes: int, triangles: int}>  $layers
     * @param  array<string, list<array{layer: string, node: string}>>  $parts
     */
    public function __construct(
        public Collection $organs,
        public array $sexes,
        public array $layers,
        public string $manifestUrl,
        public array $parts = [],
    ) {}

    /**
     * The nodes of other layers an organ owns (none for most organs).
     *
     * @return list<array{layer: string, node: string}>
     */
    public function partsOf(string $slug): array
    {
        return $this->parts[$slug] ?? [];
    }

    /** The body an organ belongs to, or null when it belongs to every body. */
    public function sexOf(string $slug): ?string
    {
        return $this->sexes[$slug] ?? null;
    }
}
