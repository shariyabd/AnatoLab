<?php

declare(strict_types=1);

namespace App\Services\Anatomy\Graph;

/**
 * A node of a relation graph: a structure (id = its public id, as in
 * StructureResource) or a whole organ (id = `organ:<slug>`).
 */
final readonly class GraphNode
{
    public const KIND_STRUCTURE = 'structure';

    public const KIND_ORGAN = 'organ';

    /**
     * @param  'structure'|'organ'  $kind
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $organSlug,
        public string $kind,
    ) {}

    public static function organId(string $organSlug): string
    {
        return 'organ:'.$organSlug;
    }
}
