<?php

declare(strict_types=1);

use App\Enums\PathwayKind;
use App\Models\AnatomicalStructure;
use App\Models\AnatomyPathway;
use App\Models\AnatomyPathwayStep;
use App\Models\Organ;
use App\Models\User;
use Database\Seeders\AnatomySeeder;
use Illuminate\Support\Facades\Route;

/*
| Handover 20 phase 4: the graph and pathway API, exact §4.1 shapes, en + bn.
*/

beforeEach(function (): void {
    $this->seed(AnatomySeeder::class);

    $this->heart = Organ::query()->where('slug', 'heart')->sole();
    $this->lungs = Organ::query()->where('slug', 'lungs')->sole();
    $this->lv = AnatomicalStructure::query()->where('organ_id', $this->heart->id)->where('slug', 'left-ventricle')->sole();
    $this->rv = AnatomicalStructure::query()->where('organ_id', $this->heart->id)->where('slug', 'right-ventricle')->sole();

    $this->heart->setTranslation('bn', 'name', 'হৃৎপিণ্ড');
    $this->lungs->setTranslation('bn', 'name', 'ফুসফুস');
    $this->lv->setTranslation('bn', 'name', 'বাম নিলয়');

    $this->pathway = AnatomyPathway::factory()->published()->create([
        'slug' => 'pulmonary-circulation',
        'name' => 'Pulmonary circulation',
        'kind' => PathwayKind::BloodFlow,
    ]);
    $this->pathway->setTranslation('bn', 'name', 'ফুসফুসীয় সংবহন');

    $first = AnatomyPathwayStep::factory()->forStructure($this->rv)->create([
        'pathway_id' => $this->pathway->id,
        'position' => 1,
        'caption' => 'The right ventricle pumps.',
        'edge_label' => 'through the pulmonary valve',
    ]);
    $first->setTranslations('bn', ['caption' => 'ডান নিলয় পাম্প করে।', 'edge_label' => 'পালমোনারি কপাটিকা দিয়ে']);

    AnatomyPathwayStep::factory()->create([
        'pathway_id' => $this->pathway->id,
        'position' => 2,
        'organ_id' => $this->lungs->id,
        'caption' => 'Gas exchange.',
    ]);

    $this->actingAs(User::factory()->create());
});

it('registers the four graph and pathway routes', function (): void {
    foreach (['api.v1.graph.structure', 'api.v1.graph.organ', 'api.v1.pathways.index', 'api.v1.pathways.show'] as $name) {
        expect(Route::has($name))->toBeTrue($name);
    }

    expect(route('api.v1.graph.structure', ['structure' => 5], false))->toBe('/api/v1/structures/5/graph')
        ->and(route('api.v1.graph.organ', ['organ' => 'heart'], false))->toBe('/api/v1/organs/heart/graph')
        ->and(route('api.v1.pathways.index', [], false))->toBe('/api/v1/pathways')
        ->and(route('api.v1.pathways.show', ['slug' => 'airway'], false))->toBe('/api/v1/pathways/airway');
});

it('rejects guests on every endpoint', function (): void {
    auth()->logout();

    $this->getJson("/api/v1/structures/{$this->lv->id}/graph")->assertUnauthorized();
    $this->getJson('/api/v1/organs/heart/graph')->assertUnauthorized();
    $this->getJson('/api/v1/pathways')->assertUnauthorized();
    $this->getJson('/api/v1/pathways/pulmonary-circulation')->assertUnauthorized();
});

it('returns a structure graph in the contract shape', function (): void {
    $response = $this->getJson("/api/v1/structures/{$this->lv->id}/graph?depth=1")->assertOk();

    $response->assertExactJsonStructure([
        'data' => [
            'root' => ['id', 'name', 'organSlug'],
            'nodes' => ['*' => ['id', 'name', 'organSlug', 'kind']],
            'edges' => ['*' => ['from', 'to', 'type', 'label']],
        ],
    ]);

    expect($response->json('data.root'))->toBe(['id' => (string) $this->lv->id, 'name' => 'Left Ventricle', 'organSlug' => 'heart'])
        ->and($response->json('data.nodes.0'))->toBe(['id' => (string) $this->lv->id, 'name' => 'Left Ventricle', 'organSlug' => 'heart', 'kind' => 'structure'])
        ->and($response->json('data.edges'))->toContain([
            'from' => (string) $this->lv->id,
            'to' => (string) $this->rv->id,
            'type' => 'counterpart',
            'label' => 'Counterpart of',
        ]);
});

it('returns a structure graph in Bangla', function (): void {
    $response = $this->withHeader('Accept-Language', 'bn')->getJson("/api/v1/structures/{$this->lv->id}/graph")->assertOk();

    expect($response->json('data.root.name'))->toBe('বাম নিলয়')
        ->and(collect($response->json('data.edges'))->firstWhere('type', 'counterpart')['label'])->toBe('বিপরীত পাশের প্রতিরূপ');
});

it('validates depth and 404s an unknown or unpublished structure', function (): void {
    $this->getJson("/api/v1/structures/{$this->lv->id}/graph?depth=3")->assertUnprocessable()->assertJsonValidationErrors('depth');
    $this->getJson("/api/v1/structures/{$this->lv->id}/graph?depth=two")->assertUnprocessable();
    $this->getJson("/api/v1/structures/{$this->lv->id}/graph?depth=2")->assertOk();
    $this->getJson('/api/v1/structures/999999/graph')->assertNotFound();

    $this->lv->update(['is_published' => false]);
    $this->getJson("/api/v1/structures/{$this->lv->id}/graph")->assertNotFound();
});

it('returns an organ graph in the contract shape, en and bn', function (): void {
    $en = $this->getJson('/api/v1/organs/heart/graph')->assertOk();
    $bn = $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/organs/heart/graph')->assertOk();

    $en->assertExactJsonStructure([
        'data' => [
            'root' => ['id', 'name', 'organSlug'],
            'nodes' => ['*' => ['id', 'name', 'organSlug', 'kind']],
            'edges' => ['*' => ['from', 'to', 'type', 'label']],
        ],
    ]);

    expect($en->json('data.root'))->toBe(['id' => 'organ:heart', 'name' => 'Heart', 'organSlug' => 'heart'])
        ->and($en->json('data.nodes.0.kind'))->toBe('organ')
        ->and($en->json('data.nodes'))->toHaveCount(10)
        ->and($en->json('data.edges'))->toContain(['from' => (string) $this->lv->id, 'to' => 'organ:heart', 'type' => 'part_of', 'label' => 'Part of'])
        ->and($bn->json('data.root.name'))->toBe('হৃৎপিণ্ড')
        ->and(collect($bn->json('data.nodes'))->firstWhere('id', (string) $this->lv->id)['name'])->toBe('বাম নিলয়');

    $this->getJson('/api/v1/organs/no-such-organ/graph')->assertNotFound();

    Organ::factory()->create(['slug' => 'draft-organ']);
    $this->getJson('/api/v1/organs/draft-organ/graph')->assertNotFound();
});

it('lists pathways in the contract shape, optionally by organ', function (): void {
    AnatomyPathway::factory()->create(['slug' => 'draft-pathway']);

    $all = $this->getJson('/api/v1/pathways')->assertOk();

    expect($all->json())->toBe(['data' => [[
        'slug' => 'pulmonary-circulation',
        'name' => 'Pulmonary circulation',
        'kind' => 'blood_flow',
        'stepCount' => 2,
        'organSlugs' => ['heart', 'lungs'],
    ]]]);

    expect($this->getJson('/api/v1/pathways?organ=lungs')->assertOk()->json('data.*.slug'))->toBe(['pulmonary-circulation'])
        ->and($this->getJson('/api/v1/pathways?organ=brain')->assertOk()->json('data'))->toBe([])
        ->and($this->getJson('/api/v1/pathways?organ=no-such-organ')->assertOk()->json('data'))->toBe([])
        ->and($this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/pathways')->json('data.0.name'))->toBe('ফুসফুসীয় সংবহন');

    $this->getJson('/api/v1/pathways?organ=Bad%20Slug')->assertUnprocessable();
});

it('shows one pathway in the contract shape, en and bn', function (): void {
    $en = $this->getJson('/api/v1/pathways/pulmonary-circulation')->assertOk();

    expect($en->json())->toBe(['data' => [
        'slug' => 'pulmonary-circulation',
        'name' => 'Pulmonary circulation',
        'kind' => 'blood_flow',
        'steps' => [
            [
                'position' => 1,
                'structureId' => (string) $this->rv->id,
                'organSlug' => 'heart',
                'name' => 'Right Ventricle',
                'caption' => 'The right ventricle pumps.',
                'edgeLabel' => 'through the pulmonary valve',
            ],
            [
                'position' => 2,
                'structureId' => null,
                'organSlug' => 'lungs',
                'name' => 'Lungs',
                'caption' => 'Gas exchange.',
                'edgeLabel' => null,
            ],
        ],
    ]]);

    $bn = $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/pathways/pulmonary-circulation')->assertOk();

    expect($bn->json('data.name'))->toBe('ফুসফুসীয় সংবহন')
        ->and($bn->json('data.steps.0.caption'))->toBe('ডান নিলয় পাম্প করে।')
        ->and($bn->json('data.steps.0.edgeLabel'))->toBe('পালমোনারি কপাটিকা দিয়ে')
        ->and($bn->json('data.steps.1.name'))->toBe('ফুসফুস');
});

it('404s an unpublished or unknown pathway', function (): void {
    AnatomyPathway::factory()->create(['slug' => 'draft-pathway']);

    $this->getJson('/api/v1/pathways/draft-pathway')->assertNotFound();
    $this->getJson('/api/v1/pathways/no-such-pathway')->assertNotFound();
});

it('carries no answer key', function (): void {
    expect($this->getJson('/api/v1/pathways/pulmonary-circulation')->json())->toCarryNoAnswerKey()
        ->and($this->getJson("/api/v1/structures/{$this->lv->id}/graph?depth=2")->json())->toCarryNoAnswerKey();
});
