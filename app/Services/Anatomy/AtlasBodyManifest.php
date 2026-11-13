<?php

declare(strict_types=1);

namespace App\Services\Anatomy;

use JsonException;

/**
 * What the Body Atlas needs from the BodyParts3D asset manifest (handover 19,
 * contract C1): the layer GLBs, their part nodes, the organs each node draws,
 * and which organs are illustrative.
 *
 * The manifest is a static file (420 KB, mostly flow paths and anchors). The
 * atlas needs a few kilobytes of it, so the server reads it and hands the page
 * only that. A missing or malformed manifest reads as an empty body rather
 * than an error: the atlas then places only the organs that carry their own
 * `atlas_placement`.
 */
final class AtlasBodyManifest
{
    public const PUBLIC_PATH = 'models/bp3d/manifest.json';

    /** C1 layer keys, in the order the layer panel lists them (outside in). */
    public const LAYER_KEYS = ['skin', 'skeleton', 'muscles', 'arteries', 'veins', 'nerves', 'lymphatic', 'organs'];

    /** @var array<string, mixed>|null */
    private ?array $decoded = null;

    public function __construct(private readonly ?string $path = null) {}

    /**
     * The layers the manifest ships, in panel order.
     *
     * @return list<array{key: string, file: string, bytes: int, nodes: list<array{node: string, system: string|null, sex: 'male'|'female'|null}>, coveredBy: array<string, string>}>
     */
    public function layers(): array
    {
        $rows = [];

        foreach ($this->list('layers') as $layer) {
            $key = $layer['key'] ?? null;
            $file = $layer['file'] ?? null;

            if (! is_string($key) || ! is_string($file) || ! in_array($key, self::LAYER_KEYS, true)) {
                continue;
            }

            $rows[$key] = [
                'key' => $key,
                'file' => $file,
                'bytes' => is_int($layer['bytes'] ?? null) ? $layer['bytes'] : 0,
                'nodes' => self::nodes($layer['nodes'] ?? null),
                'coveredBy' => self::coveredBy($layer['coveredBy'] ?? null),
            ];
        }

        $ordered = [];

        foreach (self::LAYER_KEYS as $key) {
            if (isset($rows[$key])) {
                $ordered[] = $rows[$key];
            }
        }

        return $ordered;
    }

    /**
     * Organ slugs the manifest has a model for.
     *
     * @return list<string>
     */
    public function organSlugs(): array
    {
        $slugs = [];

        foreach ($this->list('organs') as $organ) {
            if (is_string($organ['slug'] ?? null) && $organ['slug'] !== '') {
                $slugs[] = $organ['slug'];
            }
        }

        return $slugs;
    }

    /**
     * Organs built wholly or partly from procedural geometry (C1 `illustrative`).
     *
     * @return list<string>
     */
    public function illustrative(): array
    {
        $value = $this->decoded()['illustrative'] ?? null;

        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, fn (mixed $slug): bool => is_string($slug)));
    }

    /**
     * @return list<array{node: string, system: string|null, sex: 'male'|'female'|null}>
     */
    private static function nodes(mixed $nodes): array
    {
        $clean = [];

        foreach (is_array($nodes) ? $nodes : [] as $node) {
            if (! is_array($node) || ! is_string($node['node'] ?? null) || $node['node'] === '') {
                continue;
            }

            $sex = $node['sex'] ?? null;

            $clean[] = [
                'node' => $node['node'],
                'system' => is_string($node['system'] ?? null) ? $node['system'] : null,
                'sex' => $sex === 'male' || $sex === 'female' ? $sex : null,
            ];
        }

        return $clean;
    }

    /**
     * @return array<string, string>
     */
    private static function coveredBy(mixed $value): array
    {
        $clean = [];

        foreach (is_array($value) ? $value : [] as $slug => $layer) {
            if (is_string($slug) && is_string($layer)) {
                $clean[$slug] = $layer;
            }
        }

        return $clean;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function list(string $key): array
    {
        $value = $this->decoded()[$key] ?? null;

        if (! is_array($value) || ! array_is_list($value)) {
            return [];
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = array_values(array_filter($value, 'is_array'));

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function decoded(): array
    {
        if ($this->decoded !== null) {
            return $this->decoded;
        }

        $path = $this->path ?? public_path(self::PUBLIC_PATH);
        $contents = is_file($path) ? file_get_contents($path) : false;

        if ($contents === false) {
            return $this->decoded = [];
        }

        try {
            $decoded = json_decode($contents, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $this->decoded = [];
        }

        /** @var array<string, mixed> $manifest */
        $manifest = is_array($decoded) ? $decoded : [];

        return $this->decoded = $manifest;
    }
}
