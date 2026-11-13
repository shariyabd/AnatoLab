<?php

declare(strict_types=1);

use App\Enums\OrganStatus;
use App\Models\BodySystem;
use App\Models\Organ;
use App\Models\User;
use App\Services\Anatomy\AtlasBodyManifest;
use App\Services\Anatomy\AtlasLayerParts;
use App\Services\Anatomy\AtlasService;
use App\Services\Anatomy\AtlasSystemPalette;
use Database\Seeders\AnatomySeeder;
use Database\Seeders\OrganEditorialSeeder;

/*
| The Body Atlas page (handover 18 C6; the BodyParts3D body, handover 19
| B-ATLAS-V2).
|
| `organs` and `layers` are handed to BodyAtlasViewer.loadBody as-is, so their
| shapes are AtlasOrganDto and AtlasLayerDto in resources/js/anatomy/atlas/types.ts
| plus the card copy. These tests read the shipped public/models/bp3d/manifest.json.
*/

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
});

/**
 * @param  array<string, mixed>  $attributes
 */
function atlasOrgan(array $attributes = [], ?BodySystem $system = null, bool $published = true): Organ
{
    $factory = Organ::factory();

    if ($published) {
        $factory = $factory->published();
    }

    if ($system !== null) {
        $factory = $factory->for($system);
    }

    return $factory->create([
        'atlas_placement' => ['position' => [0.1, 2.3, 0.1], 'size' => 0.75, 'rotation' => [0, 0, 0]],
        ...$attributes,
    ]);
}

it('sends a guest to log in', function (): void {
    auth()->logout();

    $this->get('/atlas')->assertRedirect('/login');
});

it('is named atlas.index', function (): void {
    expect(route('atlas.index', absolute: false))->toBe('/atlas');
});

it('draws a manifest organ from its organs-layer node, with the card copy', function (): void {
    $system = BodySystem::factory()->create(['slug' => 'digestive', 'name' => 'Digestive System']);
    $organ = atlasOrgan([
        'slug' => 'stomach',
        'name' => 'Stomach',
        'accent_color' => '#B5654A',
        'tagline' => 'The body’s mixing bag.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Upper left abdomen'],
            ['icon' => 'weight', 'label' => 'Capacity', 'value' => '1–1.5 L'],
            ['icon' => 'droplet', 'label' => 'Gastric juice', 'value' => '2 L a day'],
            ['icon' => 'clock', 'label' => 'Emptying', 'value' => '2–4 h'],
        ],
    ], $system);

    $this->get('/atlas')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Atlas')
            ->has('organs', 1)
            ->where('organs.0.id', (string) $organ->id)
            ->where('organs.0.slug', 'stomach')
            ->where('organs.0.name', 'Stomach')
            ->where('organs.0.system', [
                'slug' => 'digestive',
                'name' => 'Digestive System',
                'color' => AtlasSystemPalette::colorFor('digestive'),
            ])
            ->where('organs.0.accentColor', '#B5654A')
            ->where('organs.0.sex', null)
            ->where('organs.0.source', ['kind' => 'layer', 'parts' => [['layer' => 'organs', 'node' => 'stomach']]])
            ->where('organs.0.published', true)
            ->where('organs.0.illustrative', false)
            ->where('organs.0.tagline', 'The body’s mixing bag.')
            ->has('organs.0.thumbnailUrl')
            ->where('organs.0.structureCount', 0)
            ->has('organs.0.keyFacts', 3)
            ->where('organs.0.keyFacts.0.label', 'Location')
            ->where('systems', [[
                'slug' => 'digestive',
                'name' => 'Digestive System',
                'color' => AtlasSystemPalette::colorFor('digestive'),
                'organCount' => 1,
            ]])
        );
});

it('ships the eight body layers, the first three shown, with their node maps', function (): void {
    $this->get('/atlas')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('layers', 8)
            ->where('layers', function ($layers): bool {
                $byKey = collect($layers)->keyBy('key');

                expect($byKey->keys()->all())->toBe(AtlasBodyManifest::LAYER_KEYS)
                    ->and($byKey['skin']['url'])->toBe('/models/bp3d/body/skin.glb')
                    ->and($byKey['skin']['visible'])->toBeTrue()
                    ->and($byKey['skin']['system'])->toBe('integumentary')
                    ->and($byKey['skeleton']['visible'])->toBeTrue()
                    ->and($byKey['organs']['visible'])->toBeTrue()
                    ->and($byKey['muscles']['visible'])->toBeFalse()
                    ->and($byKey['nerves']['visible'])->toBeFalse()
                    ->and($byKey['nerves']['bytes'])->toBeGreaterThan(0)
                    ->and($byKey['skeleton']['redundantNodes'])->toBe(['skeleton__larynx-cartilages', 'skeleton__hyoid'])
                    ->and($byKey['lymphatic']['redundantNodes'])->toBe(['lymphatic__spleen', 'lymphatic__thymus'])
                    ->and($byKey['organs']['sexNodes'])->toMatchArray([
                        'uterus' => 'female', 'ovaries' => 'female', 'testes' => 'male', 'penis' => 'male',
                    ])
                    ->and($byKey['organs']['nodeSystems']['heart'])->toBe('cardiovascular')
                    ->and($byKey['skin'])->not->toHaveKey('sexNodes');

                return true;
            })
        );
});

it('maps the organs another layer draws to that layer’s parts', function (): void {
    $system = BodySystem::factory()->create(['slug' => 'musculoskeletal']);
    atlasOrgan(['slug' => 'skull', 'name' => 'Skull'], $system, published: false);
    atlasOrgan(['slug' => 'vascular-system', 'name' => 'Vascular system'], $system, published: false);
    atlasOrgan(['slug' => 'spinal-cord', 'name' => 'Spinal cord'], $system, published: false);
    atlasOrgan(['slug' => 'peripheral-nerves', 'name' => 'Peripheral nerves'], $system, published: false);
    atlasOrgan(['slug' => 'spleen', 'name' => 'Spleen'], $system, published: false);

    $sources = collect(app(AtlasService::class)->entries())
        ->mapWithKeys(fn ($entry): array => [$entry->organ->slug => $entry->source['parts'] ?? []]);

    expect($sources['skull'])->toBe([
        ['layer' => 'skeleton', 'node' => 'skeleton__skull'],
        ['layer' => 'skeleton', 'node' => 'skeleton__mandible'],
    ])
        ->and(collect($sources['vascular-system'])->pluck('layer')->unique()->values()->all())->toBe(['arteries', 'veins'])
        ->and(count($sources['vascular-system']))->toBe(22)
        ->and($sources['spinal-cord'])->toBe([['layer' => 'nerves', 'node' => 'nerves__spinal-cord']])
        ->and(collect($sources['peripheral-nerves'])->pluck('node')->all())->not->toContain('nerves__spinal-cord')
        ->and(count($sources['peripheral-nerves']))->toBe(17)
        ->and($sources['spleen'])->toBe([
            ['layer' => 'organs', 'node' => 'spleen'],
            ['layer' => 'lymphatic', 'node' => 'lymphatic__spleen'],
        ]);
});

it('gives every one of the 44 manifest organs something to draw', function (): void {
    $manifest = new AtlasBodyManifest;
    $layerNodes = [];

    foreach ($manifest->layers() as $layer) {
        $layerNodes[$layer['key']] = array_map(fn (array $node): string => $node['node'], $layer['nodes']);
    }

    $parts = AtlasLayerParts::resolve($layerNodes);

    expect($manifest->organSlugs())->toHaveCount(44);

    foreach ($manifest->organSlugs() as $slug) {
        $drawn = in_array($slug, $layerNodes['organs'], true) || ($parts[$slug] ?? []) !== [];
        expect($drawn)->toBeTrue("{$slug} has no node in any layer");
    }
});

it('lists a taxonomy draft the body draws, marked unpublished, and flags sex and illustration', function (): void {
    $system = BodySystem::factory()->create(['slug' => 'reproductive']);
    atlasOrgan(['slug' => 'uterus', 'name' => 'Uterus'], $system, published: false);
    atlasOrgan(['slug' => 'testes', 'name' => 'Testes'], $system, published: false);

    $this->get('/atlas')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('organs', 2)
            ->where('organs.0.slug', 'testes')
            ->where('organs.0.sex', 'male')
            ->where('organs.0.illustrative', false)
            ->where('organs.1.slug', 'uterus')
            ->where('organs.1.sex', 'female')
            ->where('organs.1.published', false)
            ->where('organs.1.illustrative', true)
        );
});

it('places a published organ the manifest does not know from its own model', function (): void {
    $organ = atlasOrgan(['atlas_placement' => ['position' => [-0.18, 4.33, 0.43], 'size' => 0.14, 'mirror' => true]]);

    $this->get('/atlas')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('organs.0.source.kind', 'model')
            ->where('organs.0.source.url', fn (string $url): bool => str_contains($url, $organ->slug))
            ->where('organs.0.source.placement', [
                'position' => [-0.18, 4.33, 0.43],
                'size' => 0.14,
                'rotation' => [0, 0, 0],
                'mirror' => true,
            ])
        );
});

it('leaves out drafts and malformed placements the manifest does not know', function (): void {
    atlasOrgan(['name' => 'Placed']);
    atlasOrgan(['name' => 'Draft'], published: false);
    Organ::factory()->published()->create(['name' => 'No placement', 'atlas_placement' => null]);
    atlasOrgan(['name' => 'No size', 'atlas_placement' => ['position' => [0, 0, 0]]]);
    atlasOrgan(['name' => 'Short vector', 'atlas_placement' => ['position' => [0, 0], 'size' => 1]]);
    atlasOrgan(['name' => 'Zero size', 'atlas_placement' => ['position' => [0, 0, 0], 'size' => 0]]);
    atlasOrgan(['name' => 'Bad rotation', 'atlas_placement' => ['position' => [0, 0, 0], 'size' => 1, 'rotation' => 'x']]);

    $this->get('/atlas')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('organs', 1)->where('organs.0.name', 'Placed'));
});

it('treats a missing manifest as a body with no layers', function (): void {
    app()->instance(AtlasBodyManifest::class, new AtlasBodyManifest(base_path('tests/does-not-exist.json')));
    atlasOrgan(['name' => 'Placed']);
    atlasOrgan(['slug' => 'stomach', 'name' => 'Stomach', 'atlas_placement' => null]);

    $this->get('/atlas')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('layers', [])
            ->has('organs', 1)
            ->where('organs.0.name', 'Placed')
            ->where('organs.0.source.kind', 'model')
        );
});

it('counts organs per system and orders the legend by name', function (): void {
    $digestive = BodySystem::factory()->create(['slug' => 'digestive', 'name' => 'Digestive']);
    $cardio = BodySystem::factory()->create(['slug' => 'cardiovascular', 'name' => 'Cardiovascular']);
    atlasOrgan(['slug' => 'liver', 'name' => 'Liver'], $digestive);
    atlasOrgan(['slug' => 'pancreas', 'name' => 'Pancreas'], $digestive);
    atlasOrgan(['slug' => 'heart', 'name' => 'Heart'], $cardio);

    $this->get('/atlas')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('organs', 3)
            ->where('systems.0.slug', 'cardiovascular')
            ->where('systems.0.organCount', 1)
            ->where('systems.1.slug', 'digestive')
            ->where('systems.1.organCount', 2)
        );
});

it('gives a system missing from the palette the fallback colour', function (): void {
    $system = BodySystem::factory()->create(['slug' => 'imaginary', 'name' => 'Imaginary']);
    atlasOrgan([], $system);

    $this->get('/atlas')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('systems.0.color', AtlasSystemPalette::FALLBACK));
});

it('sends organ and system names in Bangla for a Bangla reader', function (): void {
    $system = BodySystem::factory()->create(['slug' => 'digestive', 'name' => 'Digestive System']);
    $system->setTranslation('bn', 'name', 'পরিপাকতন্ত্র');
    $organ = atlasOrgan(['slug' => 'stomach', 'name' => 'Stomach', 'tagline' => 'Mixing bag'], $system);
    $organ->setTranslations('bn', ['name' => 'পাকস্থলী', 'tagline' => 'খাবার মেশানোর থলি']);

    $this->withCookie('locale', 'bn')
        ->withHeader('Accept-Language', 'bn')
        ->get('/atlas')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('organs.0.name', 'পাকস্থলী')
            ->where('organs.0.tagline', 'খাবার মেশানোর থলি')
            ->where('organs.0.system.name', 'পরিপাকতন্ত্র')
            ->where('systems.0.name', 'পরিপাকতন্ত্র')
            ->where('messages', fn ($messages): bool => ($messages['atlas.title'] ?? null) === 'পুরো দেহ, স্তরে স্তরে')
        );
});

it('renders an empty atlas rather than failing', function (): void {
    $this->get('/atlas')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('organs', 0)->where('systems', []));
});

it('never ships an answer key', function (): void {
    atlasOrgan(['slug' => 'heart']);

    $body = $this->get('/atlas')->assertOk()->getContent();

    expect($body)->not->toContain('is_correct')
        ->not->toContain('correct_structure_id')
        ->not->toContain('correct_option_id')
        ->not->toContain('correct_sequence');
});

it('draws every seeded organ from the body, with its card copy', function (): void {
    $this->seed(AnatomySeeder::class);
    $this->seed(OrganEditorialSeeder::class);

    $entries = app(AtlasService::class)->entries();
    $published = collect($entries)->filter(fn ($entry): bool => $entry->organ->status === OrganStatus::Published);

    expect($published->map(fn ($entry): string => $entry->organ->slug)->sort()->values()->all())->toBe([
        'brain', 'eyeball', 'heart', 'intestine', 'kidneys', 'liver', 'lungs', 'pancreas', 'skin',
    ]);

    foreach ($published as $entry) {
        expect($entry->source['kind'])->toBe('layer');
    }

    $this->get('/atlas')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('organs', fn ($organs): bool => collect($organs)
                ->where('published', true)
                ->every(fn (array $organ): bool => count($organ['keyFacts']) === 3 && $organ['structureCount'] > 0))
        );
});
