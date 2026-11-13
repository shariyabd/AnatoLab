<?php

declare(strict_types=1);

namespace App\Http\Resources\Living;

use App\Services\Living\LivingBodyScene;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The Living Body page props (handover 19, contract C6): `organs`, `layers`
 * and `manifestUrl`.
 *
 * Resolved to plain arrays for Inertia, for the reason AtlasController gives:
 * the composable hands the organ objects to the viewer as they are, so there
 * must be no `data` wrapper to unwrap. Layer names are not sent — the page
 * translates `living.layers.<key>` itself.
 *
 * @mixin LivingBodyScene
 */
final class LivingBodyResource extends JsonResource
{
    public function __construct(LivingBodyScene $scene)
    {
        parent::__construct($scene);
    }

    /**
     * @return array{organs: list<array<string, mixed>>, layers: list<array{key: string, url: string, bytes: int, triangles: int}>, manifestUrl: string}
     */
    public function toArray(Request $request): array
    {
        /** @var LivingBodyScene $scene */
        $scene = $this->resource;
        $organs = [];

        foreach ($scene->organs as $organ) {
            /** @var 'male'|'female'|null $sex */
            $sex = $scene->sexOf($organ->slug);
            $organs[] = (new LivingOrganResource($organ, $sex, $scene->partsOf($organ->slug)))->resolve($request);
        }

        return [
            'organs' => $organs,
            'layers' => $scene->layers,
            'manifestUrl' => $scene->manifestUrl,
        ];
    }
}
