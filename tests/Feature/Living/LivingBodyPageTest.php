<?php

declare(strict_types=1);

use App\Models\BodySystem;
use App\Models\Organ;
use App\Models\OrganStory;
use App\Models\User;
use App\Services\Anatomy\AtlasLayerParts;
use App\Services\Anatomy\AtlasSystemPalette;
use App\Services\Living\LivingBodyManifest;
use App\Services\Living\LivingBodyService;
use Illuminate\Support\Facades\DB;

/*
| The Living Body page (handover 19, contract C6): LivingBodyController,
| LivingBodyService and the LivingBody/LivingOrgan resources.
|
| The manifest is a fixture file so the tests do not depend on which organs
| the asset lanes have shipped; one test reads the real shipped manifest.
*/

/**
 * @param  array<string, mixed>  $manifest
 */
function livingManifestFile(array $manifest): string
{
    $path = tempnam(sys_get_temp_dir(), 'living-manifest-');
    file_put_contents($path, json_encode($manifest, JSON_THROW_ON_ERROR));

    return $path;
}

/**
 * @return array<string, mixed>
 */
function livingFixtureManifest(): array
{
    return [
        'version' => 1,
        'organs' => [],
        'layers' => [
            // Deliberately out of panel order, with one layer the page does not know.
            ['key' => 'organs', 'file' => 'models/bp3d/body/organs.glb', 'bytes' => 2000, 'triangles' => 300,
                'nodes' => [
                    ['node' => 'heart', 'system' => 'cardiovascular'],
                    ['node' => 'uterus', 'system' => 'reproductive', 'sex' => 'female'],
                    ['node' => 'testes', 'system' => 'reproductive', 'sex' => 'male'],
                    ['node' => 'spleen', 'system' => 'lymphatic'],
                ]],
            ['key' => 'skeleton', 'file' => 'models/bp3d/body/skeleton.glb', 'bytes' => 800, 'triangles' => 100,
                'nodes' => [
                    ['node' => 'skeleton__skull'],
                    ['node' => 'skeleton__mandible'],
                    ['node' => 'skeleton__femur-left'],
                ]],
            ['key' => 'skin', 'file' => 'models/bp3d/body/skin.glb', 'bytes' => 300, 'triangles' => 90],
            ['key' => 'tattoos', 'file' => 'models/bp3d/body/tattoos.glb'],
        ],
        'paths' => [],
    ];
}

beforeEach(function (): void {
    $this->manifestPath = livingManifestFile(livingFixtureManifest());
    $this->app->instance(LivingBodyManifest::class, new LivingBodyManifest($this->manifestPath));
    $this->actingAs(User::factory()->create());
});

afterEach(function (): void {
    @unlink($this->manifestPath);
});

it('sends a guest to log in', function (): void {
    auth()->logout();

    $this->get('/living-body')->assertRedirect('/login');
});

it('is named living.index', function (): void {
    expect(route('living.index', absolute: false))->toBe('/living-body');
});

it('renders the LivingBody component with layers in panel order and the manifest url', function (): void {
    $this->get('/living-body')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('LivingBody')
            ->where('manifestUrl', '/models/bp3d/manifest.json')
            ->where('layers', [
                ['key' => 'skin', 'url' => '/models/bp3d/body/skin.glb', 'bytes' => 300, 'triangles' => 90],
                ['key' => 'skeleton', 'url' => '/models/bp3d/body/skeleton.glb', 'bytes' => 800, 'triangles' => 100],
                ['key' => 'organs', 'url' => '/models/bp3d/body/organs.glb', 'bytes' => 2000, 'triangles' => 300],
            ])
            ->has('organs', 0));
});

it('lists the drawn organs the database knows, with system, sex, story narration and links', function (): void {
    $cardio = BodySystem::factory()->create(['slug' => 'cardiovascular', 'name' => 'Cardiovascular system']);
    $repro = BodySystem::factory()->create(['slug' => 'reproductive', 'name' => 'Reproductive system']);

    $heart = Organ::factory()->published()->for($cardio)->create([
        'slug' => 'heart',
        'name' => 'Heart',
        'tagline' => 'The body’s tireless pump.',
        'accent_color' => '#E5484D',
    ]);
    OrganStory::factory()->for($heart)->create(['narration' => 'I am your heart. I beat about 100,000 times a day.']);

    Organ::factory()->for($repro)->create(['slug' => 'uterus', 'name' => 'Uterus', 'tagline' => null]);
    // In the database but not drawn by the organs layer: nothing to click on here.
    Organ::factory()->published()->for($cardio)->create(['slug' => 'aorta-extra', 'name' => 'Aorta']);

    $this->get('/living-body')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('LivingBody')
            ->has('organs', 2)
            ->where('organs.0', [
                'slug' => 'heart',
                'name' => 'Heart',
                'system' => [
                    'slug' => 'cardiovascular',
                    'name' => 'Cardiovascular system',
                    'color' => AtlasSystemPalette::colorFor('cardiovascular'),
                ],
                'accentColor' => '#E5484D',
                'sex' => null,
                'parts' => [],
                'tagline' => 'The body’s tireless pump.',
                'published' => true,
                'hasStory' => true,
                'narration' => 'I am your heart. I beat about 100,000 times a day.',
                'exploreUrl' => '/explore/heart',
            ])
            ->where('organs.1.slug', 'uterus')
            ->where('organs.1.sex', 'female')
            ->where('organs.1.published', false)
            ->where('organs.1.hasStory', false)
            ->where('organs.1.narration', null)
            ->where('organs.1.tagline', null)
            ->where('organs.1.exploreUrl', null));
});

it('never sends a draft organ\'s story narration, in either language', function (): void {
    $repro = BodySystem::factory()->create(['slug' => 'reproductive']);
    $uterus = Organ::factory()->for($repro)->create(['slug' => 'uterus', 'name' => 'Uterus']);
    $story = OrganStory::factory()->for($uterus)->create(['narration' => 'Unreviewed draft narration.']);
    $story->setTranslation('bn', 'narration', 'অপর্যালোচিত খসড়া বর্ণনা।');

    foreach (['en', 'bn'] as $locale) {
        $this->actingAs(User::factory()->create(['locale' => $locale]))
            ->get('/living-body')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('locale', $locale)
                ->where('organs.0.slug', 'uterus')
                ->where('organs.0.narration', null)
                ->where('organs.0.hasStory', false));
    }
});

it('lists an organ another layer draws, with the layer nodes that are it', function (): void {
    $skeletal = BodySystem::factory()->create(['slug' => 'musculoskeletal']);
    Organ::factory()->published()->for($skeletal)->create(['slug' => 'skull', 'name' => 'Skull']);
    // Drawn by no layer of this manifest: still nothing to click on.
    Organ::factory()->published()->for($skeletal)->create(['slug' => 'hand', 'name' => 'Hand']);

    $this->get('/living-body')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('organs', 1)
            ->where('organs.0.slug', 'skull')
            ->where('organs.0.sex', null)
            ->where('organs.0.parts', [
                ['layer' => 'skeleton', 'node' => 'skeleton__skull'],
                ['layer' => 'skeleton', 'node' => 'skeleton__mandible'],
            ]));
});

it('serves organ, system, tagline and narration in Bangla, falling back to English', function (): void {
    $cardio = BodySystem::factory()->create(['slug' => 'cardiovascular', 'name' => 'Cardiovascular system']);
    $cardio->setTranslation('bn', 'name', 'রক্তসংবহনতন্ত্র');

    $heart = Organ::factory()->published()->for($cardio)->create([
        'slug' => 'heart', 'name' => 'Heart', 'tagline' => 'The body’s tireless pump.',
    ]);
    $heart->setTranslation('bn', 'name', 'হৃৎপিণ্ড');
    $story = OrganStory::factory()->for($heart)->create(['narration' => 'I am your heart.']);
    $story->setTranslation('bn', 'narration', 'আমি আপনার হৃৎপিণ্ড।');

    $this->actingAs(User::factory()->create(['locale' => 'bn']));

    $this->get('/living-body')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('locale', 'bn')
            ->where('organs.0.name', 'হৃৎপিণ্ড')
            ->where('organs.0.system.name', 'রক্তসংবহনতন্ত্র')
            ->where('organs.0.narration', 'আমি আপনার হৃৎপিণ্ড।')
            // No Bangla tagline yet: the English one, not an empty string.
            ->where('organs.0.tagline', 'The body’s tireless pump.')
            ->where('messages', fn ($messages): bool => ($messages['living.page.title'] ?? null) !== null));
});

it('reads translations for every organ in one query', function (): void {
    $system = BodySystem::factory()->create(['slug' => 'lymphatic']);

    foreach (['heart', 'spleen', 'uterus', 'testes'] as $slug) {
        $organ = Organ::factory()->for($system)->create(['slug' => $slug, 'name' => ucfirst($slug)]);
        $organ->setTranslation('bn', 'name', "bn-{$slug}");
        OrganStory::factory()->for($organ)->create();
    }

    $translationQueries = 0;
    DB::listen(function ($query) use (&$translationQueries): void {
        if (str_contains($query->sql, 'content_translations')) {
            $translationQueries++;
        }
    });

    $scene = app(LivingBodyService::class)->scene('bn');

    expect($scene->organs)->toHaveCount(4)
        ->and($scene->organs->pluck('slug')->all())->toBe(['heart', 'spleen', 'testes', 'uterus'])
        ->and($translationQueries)->toBe(1)
        ->and($scene->organs->first()?->translated('name', 'bn'))->toBe('bn-heart');
});

it('treats a missing or malformed manifest as an empty body instead of failing', function (): void {
    Organ::factory()->published()->create(['slug' => 'heart']);

    file_put_contents($this->manifestPath, '{ not json');
    $this->app->instance(LivingBodyManifest::class, new LivingBodyManifest($this->manifestPath));

    $this->get('/living-body')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('organs', 0)->where('layers', []));

    $this->app->instance(LivingBodyManifest::class, new LivingBodyManifest('/nowhere/manifest.json'));
    $scene = app(LivingBodyService::class)->scene();

    expect($scene->organs)->toHaveCount(0)->and($scene->layers)->toBe([]);
});

it('reads the shipped BodyParts3D manifest: eight layers and a sexed organs layer', function (): void {
    $manifest = new LivingBodyManifest;
    $path = public_path(LivingBodyManifest::PUBLIC_PATH);

    if (! is_file($path)) {
        $this->markTestSkipped('The BodyParts3D manifest has not been built.');
    }

    $layers = array_column($manifest->layers(), 'key');
    $sexes = $manifest->organSexes();

    expect($layers)->toBe(LivingBodyManifest::LAYER_ORDER)
        ->and($sexes)->toHaveKeys(['heart', 'lungs', 'diaphragm', 'urinary-bladder', 'stomach'])
        ->and($sexes['uterus'] ?? null)->toBe('female')
        ->and($sexes['testes'] ?? null)->toBe('male')
        ->and($sexes['heart'])->toBeNull();
});

it('draws every organ of the shipped manifest: an organs-layer node or another layer\'s parts', function (): void {
    $path = public_path(LivingBodyManifest::PUBLIC_PATH);

    if (! is_file($path)) {
        $this->markTestSkipped('The BodyParts3D manifest has not been built.');
    }

    $manifest = new LivingBodyManifest;
    $parts = AtlasLayerParts::resolve($manifest->layerNodes());
    $drawn = [...array_keys($manifest->organSexes()), ...array_keys($parts)];

    /** @var array{organs: list<array{slug: string}>} $decoded */
    $decoded = json_decode((string) file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
    $slugs = array_column($decoded['organs'], 'slug');

    expect($slugs)->toHaveCount(44)
        ->and(array_values(array_diff($slugs, $drawn)))->toBe([])
        ->and($parts['skull'] ?? [])->toContain(['layer' => 'skeleton', 'node' => 'skeleton__skull'])
        ->and(array_values(array_unique(array_column($parts['vascular-system'] ?? [], 'layer'))))->toBe(['arteries', 'veins'])
        ->and($parts['spinal-cord'] ?? [])->toBe([['layer' => 'nerves', 'node' => 'nerves__spinal-cord']])
        ->and($parts['skin'] ?? [])->toBe([['layer' => 'skin', 'node' => 'skin__whole-body']]);
});
