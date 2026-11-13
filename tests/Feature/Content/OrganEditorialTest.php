<?php

declare(strict_types=1);

use App\Http\Resources\Anatomy\OrganSummaryResource;
use App\Models\Organ;
use App\Models\User;
use Database\Seeders\AnatomySeeder;
use Database\Seeders\OrganEditorialSeeder;
use Illuminate\Support\Facades\Schema;

/*
| Organ editorial copy and Body Atlas placement — handover 18, contract C1.
|
| The copy is what the Explore information panel renders (OrganEditorial in
| resources/js/types/explore.ts); the placement is what the Body Atlas reads to
| put each organ inside the body shell.
*/

const C1_EDITORIAL_ICONS = [
    'ruler', 'weight', 'clock', 'map-pin', 'droplet', 'activity', 'zap', 'heart',
    'lungs', 'brain', 'shield', 'info', 'lightbulb', 'flame', 'eye', 'layers',
];

const C1_EDITORIAL_SLUGS = [
    'heart', 'lungs', 'brain', 'liver', 'kidneys', 'pancreas', 'intestine', 'eyeball', 'skin',
];

it('adds the editorial and placement columns to organs', function (): void {
    expect(Schema::hasColumns('organs', [
        'tagline', 'key_facts', 'did_you_know', 'medical_importance', 'atlas_placement',
    ]))->toBeTrue();
});

it('rolls the editorial columns back', function (): void {
    $migration = require database_path('migrations/2026_09_25_100000_add_editorial_columns_to_organs_table.php');

    $migration->down();
    expect(Schema::hasColumn('organs', 'tagline'))->toBeFalse()
        ->and(Schema::hasColumn('organs', 'atlas_placement'))->toBeFalse();

    $migration->up();
    expect(Schema::hasColumn('organs', 'tagline'))->toBeTrue();
});

describe('seeded', function (): void {
    beforeEach(function (): void {
        $this->seed(AnatomySeeder::class);
        $this->seed(OrganEditorialSeeder::class);
    });

    it('writes copy for all nine organs', function (): void {
        foreach (C1_EDITORIAL_SLUGS as $slug) {
            $organ = Organ::query()->where('slug', $slug)->sole();

            expect($organ->tagline)->not->toBeEmpty()
                ->and($organ->did_you_know)->not->toBeEmpty()
                ->and($organ->medical_importance)->not->toBeEmpty()
                ->and($organ->thumbnail_path)->toBe('images/organs/'.$slug.'.webp')
                ->and(count($organ->key_facts ?? []))->toBeGreaterThanOrEqual(5)->toBeLessThanOrEqual(6);

            foreach ($organ->key_facts ?? [] as $fact) {
                expect($fact)->toHaveKeys(['icon', 'label', 'value'])
                    ->and(C1_EDITORIAL_ICONS)->toContain($fact['icon']);
            }
        }
    });

    it('is idempotent', function (): void {
        $before = Organ::query()->orderBy('id')->get()->map->only([
            'slug', 'tagline', 'key_facts', 'did_you_know', 'medical_importance', 'atlas_placement', 'thumbnail_path',
        ])->all();

        $this->seed(OrganEditorialSeeder::class);

        $after = Organ::query()->orderBy('id')->get()->map->only([
            'slug', 'tagline', 'key_facts', 'did_you_know', 'medical_importance', 'atlas_placement', 'thumbnail_path',
        ])->all();

        expect($after)->toBe($before)
            ->and(Organ::query()->count())->toBe(count($before));
    });

    it('places every organ except the skin in atlas space', function (): void {
        $placed = Organ::query()->whereNotNull('atlas_placement')->pluck('atlas_placement', 'slug');

        expect($placed->keys()->sort()->values()->all())
            ->toBe(['brain', 'eyeball', 'heart', 'intestine', 'kidneys', 'liver', 'lungs', 'pancreas'])
            ->and(Organ::query()->where('slug', 'skin')->sole()->atlas_placement)->toBeNull();

        foreach ($placed as $slug => $placement) {
            expect($placement['position'])->toHaveCount(3)
                ->and($placement['rotation'])->toHaveCount(3)
                ->and($placement['size'])->toBeGreaterThan(0)->toBeLessThan(2)
                // Inside the body: soles at −5, crown at +5.
                ->and($placement['position'][1])->toBeGreaterThan(-5)->toBeLessThan(5);
        }

        $eye = $placed['eyeball'];
        expect($eye['mirror'] ?? false)->toBeTrue()
            // The right eye — the patient's right is −x.
            ->and($eye['position'][0])->toBeLessThan(0);

        // Heart above liver above intestine; brain above all of them.
        expect($placed['brain']['position'][1])->toBeGreaterThan($placed['heart']['position'][1])
            ->and($placed['heart']['position'][1])->toBeGreaterThan($placed['liver']['position'][1])
            ->and($placed['liver']['position'][1])->toBeGreaterThan($placed['intestine']['position'][1]);
    });

    it('carries the heart editorial on the Explore page props', function (): void {
        $this->actingAs(User::factory()->create());

        $this->get('/explore/heart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Explore')
                ->where('organ.slug', 'heart')
                // The OrganDto the viewer receives keeps its frozen shape.
                ->missing('organ.editorial')
                ->where('organs', function ($organs): bool {
                    $heart = collect($organs)->firstWhere('slug', 'heart');

                    return $heart['editorial']['tagline'] === 'The tireless pump'
                        && count($heart['editorial']['keyFacts']) === 6
                        && array_keys($heart['editorial']['keyFacts'][0]) === ['icon', 'label', 'value']
                        && is_string($heart['editorial']['medicalImportance'])
                        && is_string($heart['editorial']['didYouKnow']);
                })
            );
    });

    it('sends a null thumbnail while the render does not exist', function (): void {
        $this->actingAs(User::factory()->create());

        expect(is_file(public_path('images/organs/definitely-missing.webp')))->toBeFalse();
        Organ::query()->where('slug', 'heart')->sole()
            ->update(['thumbnail_path' => 'images/organs/definitely-missing.webp']);

        $this->get('/explore/heart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('organs', function ($organs): bool {
                return collect($organs)->firstWhere('slug', 'heart')['thumbnailUrl'] === null;
            }));
    });
});

it('gives a null editorial when an organ has no copy', function (): void {
    $this->actingAs(User::factory()->create());
    Organ::factory()->published()->create();

    $this->get('/explore')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('organs.0.editorial', null));
});

describe('thumbnail resolution', function (): void {
    it('resolves a rendered image through asset() when the file exists', function (): void {
        $dir = public_path('images/organs');
        $created = ! is_dir($dir);
        if ($created) {
            mkdir($dir, 0755, true);
        }
        $file = $dir.'/pest-thumbnail-probe.webp';
        file_put_contents($file, 'x');

        try {
            expect(OrganSummaryResource::resolveThumbnailUrl('images/organs/pest-thumbnail-probe.webp'))
                ->toBe(asset('images/organs/pest-thumbnail-probe.webp'));
        } finally {
            unlink($file);
            if ($created) {
                @rmdir($dir);
                @rmdir(public_path('images'));
            }
        }
    });

    it('returns null for a missing render and passes absolute URLs through', function (): void {
        expect(OrganSummaryResource::resolveThumbnailUrl('images/organs/nope.webp'))->toBeNull()
            ->and(OrganSummaryResource::resolveThumbnailUrl(null))->toBeNull()
            ->and(OrganSummaryResource::resolveThumbnailUrl(''))->toBeNull()
            ->and(OrganSummaryResource::resolveThumbnailUrl('https://cdn.example/x.webp'))->toBe('https://cdn.example/x.webp');
    });
});
