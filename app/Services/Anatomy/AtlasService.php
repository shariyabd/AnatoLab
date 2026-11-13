<?php

declare(strict_types=1);

namespace App\Services\Anatomy;

use App\Enums\OrganStatus;
use App\Models\Organ;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Database\Eloquent\Builder;

/**
 * The Body Atlas read: the BodyParts3D body and every organ in it.
 *
 * Handover 18 contract C6, moved onto the real body by handover 19
 * (B-ATLAS-V2). Takes no request and no user — the atlas is the same for
 * everyone (invariant 1); the locale is an argument.
 *
 * Which organs appear:
 *
 * - every organ the C1 manifest has a model for, **published or not**. A
 *   taxonomy draft is still drawn in the body (it is part of the anatomy), so
 *   it is selectable and its card says it is coming to the library;
 * - a published organ the manifest does not know, when it carries a valid
 *   `atlas_placement`: it is placed from its own model, as handover 18 did.
 */
final class AtlasService
{
    public function __construct(private readonly AtlasBodyManifest $manifest) {}

    /**
     * @return list<AtlasEntry>
     */
    public function entries(string $locale = 'en'): array
    {
        $layers = $this->manifest->layers();
        $manifestSlugs = $this->manifest->organSlugs();
        $illustrative = $this->manifest->illustrative();

        /** @var array<string, list<string>> $layerNodes */
        $layerNodes = [];
        /** @var array<string, 'male'|'female'|null> $organNodes */
        $organNodes = [];

        foreach ($layers as $layer) {
            $layerNodes[$layer['key']] = array_map(fn (array $node): string => $node['node'], $layer['nodes']);

            if ($layer['key'] === 'organs') {
                foreach ($layer['nodes'] as $node) {
                    $organNodes[$node['node']] = $node['sex'];
                }
            }
        }

        $layerParts = AtlasLayerParts::resolve($layerNodes);

        $organs = Organ::query()
            ->where(fn (Builder $query) => $query
                ->whereIn('slug', $manifestSlugs)
                ->orWhere(fn (Builder $query) => $query
                    ->where('status', OrganStatus::Published)
                    ->whereNotNull('atlas_placement')))
            ->with('bodySystem')
            ->withCount('publishedStructures')
            ->orderBy('name')
            ->get();

        // Organ and system names in the locale, one query (handover 19, C3).
        TranslationPreloader::load($locale, $organs);

        $entries = [];

        foreach ($organs as $organ) {
            $slug = $organ->slug;
            $parts = [];

            if (array_key_exists($slug, $organNodes)) {
                $parts[] = ['layer' => 'organs', 'node' => $slug];
            }

            foreach ($layerParts[$slug] ?? [] as $part) {
                $parts[] = $part;
            }

            if ($parts !== []) {
                $entries[] = new AtlasEntry(
                    $organ,
                    ['kind' => 'layer', 'parts' => $parts],
                    $organNodes[$slug] ?? null,
                    in_array($slug, $illustrative, true),
                );

                continue;
            }

            if ($organ->status === OrganStatus::Published && self::isValidPlacement($organ->atlas_placement)) {
                $entries[] = new AtlasEntry(
                    $organ,
                    ['kind' => 'model', 'modelPath' => $organ->model_path, 'placement' => $organ->atlas_placement ?? []],
                    null,
                    in_array($slug, $illustrative, true),
                );
            }
        }

        return $entries;
    }

    /**
     * The layers the atlas can draw, each with what the library needs to know
     * about its nodes. `file` is relative to the public root; the Resource
     * turns it into a URL.
     *
     * @return list<array{key: string, file: string, bytes: int, visible: bool, system: string|null, nodeSystems: array<string, string>, sexNodes: array<string, 'male'|'female'>, redundantNodes: list<string>}>
     */
    public function layers(): array
    {
        $rows = [];

        foreach ($this->manifest->layers() as $layer) {
            $key = $layer['key'];
            $nodeSystems = [];
            $sexNodes = [];
            $names = [];

            foreach ($layer['nodes'] as $node) {
                $names[] = $node['node'];

                if ($key === 'organs' && $node['system'] !== null) {
                    $nodeSystems[$node['node']] = $node['system'];
                }

                if ($node['sex'] !== null) {
                    $sexNodes[$node['node']] = $node['sex'];
                }
            }

            $rows[] = [
                'key' => $key,
                'file' => $layer['file'],
                'bytes' => $layer['bytes'],
                'visible' => in_array($key, AtlasLayerParts::INITIALLY_VISIBLE, true),
                'system' => AtlasLayerParts::LAYER_SYSTEMS[$key] ?? null,
                'nodeSystems' => $nodeSystems,
                'sexNodes' => $sexNodes,
                'redundantNodes' => array_values(array_intersect(AtlasLayerParts::REDUNDANT[$key] ?? [], $names)),
            ];
        }

        return $rows;
    }

    /**
     * The legend: each body system represented in the atlas, with its colour
     * and how many atlas organs belong to it. Ordered by name for a stable list.
     *
     * @param  list<AtlasEntry>  $entries  the result of `entries()`
     * @return list<array{slug: string, name: string, color: string, organCount: int}>
     */
    public function systems(array $entries, string $locale = 'en'): array
    {
        /** @var array<string, array{slug: string, name: string, color: string, organCount: int}> $systems */
        $systems = [];

        foreach ($entries as $entry) {
            $system = $entry->organ->bodySystem;
            $slug = $system->slug;

            if (! isset($systems[$slug])) {
                $systems[$slug] = [
                    'slug' => $slug,
                    'name' => (string) $system->translated('name', $locale),
                    'color' => AtlasSystemPalette::colorFor($slug),
                    'organCount' => 0,
                ];
            }

            $systems[$slug]['organCount']++;
        }

        $list = array_values($systems);
        usort($list, fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        return $list;
    }

    /**
     * `{position: [x,y,z], size: >0, rotation?: [x,y,z], mirror?: bool}`, all finite.
     *
     * @param  array<string, mixed>|null  $placement
     */
    public static function isValidPlacement(?array $placement): bool
    {
        if ($placement === null) {
            return false;
        }

        $size = $placement['size'] ?? null;

        if (! is_int($size) && ! is_float($size)) {
            return false;
        }

        if (! is_finite((float) $size) || $size <= 0) {
            return false;
        }

        if (! self::isVector($placement['position'] ?? null)) {
            return false;
        }

        return ! array_key_exists('rotation', $placement) || self::isVector($placement['rotation']);
    }

    private static function isVector(mixed $value): bool
    {
        if (! is_array($value) || ! array_is_list($value) || count($value) !== 3) {
            return false;
        }

        foreach ($value as $component) {
            if ((! is_int($component) && ! is_float($component)) || ! is_finite((float) $component)) {
                return false;
            }
        }

        return true;
    }
}
