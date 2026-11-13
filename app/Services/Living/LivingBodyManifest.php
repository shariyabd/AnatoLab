<?php

declare(strict_types=1);

namespace App\Services\Living;

use JsonException;

/**
 * What the Living Body page needs from the BodyParts3D asset manifest
 * (handover 19, contract C1): the body layers and the organs-layer nodes.
 *
 * The manifest is a static file the browser also downloads (for the flow
 * paths, which are too large for a page prop), so this reads only the small
 * parts the server has to know: which layers exist, how big each is, and which
 * organs the `organs` layer draws — with the `sex` each reproductive organ is
 * tagged with. A missing or malformed manifest reads as an empty body rather
 * than an error page: the page then shows its "no body yet" state.
 */
final class LivingBodyManifest
{
    /** Where the manifest is served from, relative to the public root. */
    public const PUBLIC_PATH = 'models/bp3d/manifest.json';

    /** The layer panel's order: outside in, organs last. */
    public const LAYER_ORDER = ['skin', 'skeleton', 'muscles', 'arteries', 'veins', 'nerves', 'lymphatic', 'organs'];

    /** @var array<string, mixed>|null */
    private ?array $decoded = null;

    public function __construct(private readonly ?string $path = null) {}

    /**
     * The body layers the manifest ships, in panel order.
     *
     * @return list<array{key: string, url: string, bytes: int, triangles: int}>
     */
    public function layers(): array
    {
        $rows = [];

        foreach ($this->list('layers') as $layer) {
            $key = $layer['key'] ?? null;
            $file = $layer['file'] ?? null;

            if (! is_string($key) || ! is_string($file) || ! in_array($key, self::LAYER_ORDER, true)) {
                continue;
            }

            $rows[$key] = [
                'key' => $key,
                'url' => '/'.ltrim($file, '/'),
                'bytes' => is_int($layer['bytes'] ?? null) ? $layer['bytes'] : 0,
                'triangles' => is_int($layer['triangles'] ?? null) ? $layer['triangles'] : 0,
            ];
        }

        $ordered = [];

        foreach (self::LAYER_ORDER as $key) {
            if (isset($rows[$key])) {
                $ordered[] = $rows[$key];
            }
        }

        return $ordered;
    }

    /**
     * The organs the `organs` layer draws, keyed by slug, with the body each
     * reproductive organ belongs to (null: every body).
     *
     * @return array<string, 'male'|'female'|null>
     */
    public function organSexes(): array
    {
        $organs = [];

        foreach ($this->list('layers') as $layer) {
            if (($layer['key'] ?? null) !== 'organs' || ! is_array($layer['nodes'] ?? null)) {
                continue;
            }

            foreach ($layer['nodes'] as $node) {
                if (! is_array($node) || ! is_string($node['node'] ?? null) || $node['node'] === '') {
                    continue;
                }

                $sex = $node['sex'] ?? null;
                $organs[$node['node']] = $sex === 'male' || $sex === 'female' ? $sex : null;
            }
        }

        return $organs;
    }

    /**
     * Every layer's part nodes, by layer key: what `AtlasLayerParts` resolves
     * the organs other layers draw against (the skull is `skeleton__skull`).
     *
     * @return array<string, list<string>>
     */
    public function layerNodes(): array
    {
        $nodes = [];

        foreach ($this->list('layers') as $layer) {
            $key = $layer['key'] ?? null;

            if (! is_string($key) || ! is_array($layer['nodes'] ?? null)) {
                continue;
            }

            foreach ($layer['nodes'] as $node) {
                if (is_array($node) && is_string($node['node'] ?? null) && $node['node'] !== '') {
                    $nodes[$key][] = $node['node'];
                }
            }
        }

        return $nodes;
    }

    /** The URL the browser fetches the whole manifest from. */
    public function url(): string
    {
        return '/'.self::PUBLIC_PATH;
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
