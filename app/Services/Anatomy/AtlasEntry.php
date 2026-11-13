<?php

declare(strict_types=1);

namespace App\Services\Anatomy;

use App\Models\Organ;

/**
 * One organ in the Body Atlas, with where the atlas draws it from.
 *
 * `source` is either the layer parts that are the organ (the BodyParts3D body,
 * handover 19 C1) or, for an organ the manifest does not know, its own model
 * and stored `atlas_placement`. Built by `AtlasService::entries()`.
 */
final readonly class AtlasEntry
{
    /**
     * @param  array{kind: 'layer', parts: list<array{layer: string, node: string}>}|array{kind: 'model', modelPath: string, placement: array<string, mixed>}  $source
     * @param  'male'|'female'|null  $sex  set for reproductive organs, which only one body shows
     */
    public function __construct(
        public Organ $organ,
        public array $source,
        public ?string $sex,
        public bool $illustrative,
    ) {}
}
