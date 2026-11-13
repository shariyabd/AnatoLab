<?php

declare(strict_types=1);

namespace App\Http\Resources\Atlas;

use App\Http\Resources\Anatomy\OrganResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One body layer of the Body Atlas: `AtlasLayerDto` in
 * resources/js/anatomy/atlas/types.ts. Wraps a row of `AtlasService::layers()`.
 *
 * The node maps are emitted only when non-empty, so they always reach the
 * client as JSON objects, never as `[]`.
 *
 * @property array{key: string, file: string, bytes: int, visible: bool, system: string|null, nodeSystems: array<string, string>, sexNodes: array<string, 'male'|'female'>, redundantNodes: list<string>} $resource
 */
final class AtlasLayerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $layer = $this->resource;

        return [
            'key' => $layer['key'],
            'url' => OrganResource::resolveModelUrl($layer['file']),
            'bytes' => $layer['bytes'],
            'visible' => $layer['visible'],
            'system' => $layer['system'],
            ...($layer['nodeSystems'] === [] ? [] : ['nodeSystems' => $layer['nodeSystems']]),
            ...($layer['sexNodes'] === [] ? [] : ['sexNodes' => $layer['sexNodes']]),
            'redundantNodes' => $layer['redundantNodes'],
        ];
    }
}
