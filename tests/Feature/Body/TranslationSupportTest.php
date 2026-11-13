<?php

declare(strict_types=1);

use App\Models\AnatomicalStructure;
use App\Models\Lesson;
use App\Models\Organ;
use App\Services\Anatomy\BodyStory;
use App\Support\I18n\LocalizedJson;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Support\Facades\DB;

/*
| The two helpers every localised payload leans on (handover 19, C3).
*/

describe('LocalizedJson::overlay', function (): void {
    it('takes prose from the translation and structure from the base', function (): void {
        $base = [
            'steps' => [
                ['type' => 'exploration', 'title' => 'Find it', 'payload' => ['instruction' => 'Rotate.', 'structures' => ['aorta']]],
                ['type' => 'knowledge_check', 'title' => 'Check', 'payload' => ['prompt' => 'Which?', 'reference' => 'a.b']],
            ],
            'scoring' => ['correct' => 10],
        ];
        $translated = [
            'steps' => [
                ['type' => 'hacked', 'title' => 'খুঁজুন', 'payload' => ['instruction' => 'ঘোরান।', 'structures' => ['vena-cava']]],
                ['title' => '', 'payload' => ['prompt' => 'কোনটি?', 'reference' => 'x.y']],
            ],
            'scoring' => ['correct' => 999],
        ];

        expect(LocalizedJson::overlay($base, $translated))->toBe([
            'steps' => [
                ['type' => 'exploration', 'title' => 'খুঁজুন', 'payload' => ['instruction' => 'ঘোরান।', 'structures' => ['aorta']]],
                ['type' => 'knowledge_check', 'title' => 'Check', 'payload' => ['prompt' => 'কোনটি?', 'reference' => 'a.b']],
            ],
            'scoring' => ['correct' => 10],
        ]);
    });

    it('treats a plain list as prose only when told to', function (): void {
        expect(LocalizedJson::overlay(['a', 'b'], ['ক', 'খ']))->toBe(['a', 'b'])
            ->and(LocalizedJson::overlay(['a', 'b'], ['ক'], true))->toBe(['ক', 'b']);
    });

    it('returns the base untouched for a missing or malformed translation', function (): void {
        expect(LocalizedJson::overlay(['title' => 'A'], null))->toBe(['title' => 'A'])
            ->and(LocalizedJson::overlay(['title' => 'A'], 'nonsense'))->toBe(['title' => 'A']);
    });
});

describe('TranslationPreloader', function (): void {
    it('loads a whole graph, DTOs included, in one query', function (): void {
        $organ = Organ::factory()->published()->create();
        $structures = AnatomicalStructure::factory()->published()->for($organ)->count(6)->create();
        $organ->setTranslation('bn', 'name', 'অঙ্গ');
        $structures[3]->setTranslation('bn', 'name', 'অংশ');

        $fresh = Organ::query()->with(['bodySystem', 'publishedStructures'])->findOrFail($organ->id);
        $dto = new BodyStory($fresh, null, new Illuminate\Database\Eloquent\Collection);

        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        TranslationPreloader::load('bn', $dto);
        $names = $fresh->publishedStructures->map(fn (AnatomicalStructure $s): mixed => $s->translated('name', 'bn'))->all();

        expect($queries)->toBe(1)
            ->and($fresh->translated('name', 'bn'))->toBe('অঙ্গ')
            ->and($names)->toContain('অংশ')
            ->and($fresh->bodySystem->translated('name', 'bn'))->toBe($fresh->bodySystem->name)
            ->and($queries)->toBe(1);
    });

    it('does nothing for English', function (): void {
        $lesson = Lesson::factory()->create();

        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        TranslationPreloader::load('en', $lesson);

        expect($queries)->toBe(0)
            ->and($lesson->relationLoaded('translations'))->toBeFalse();
    });

    it('leaves a graph that is already loaded alone', function (): void {
        $organ = Organ::factory()->create();
        TranslationPreloader::load('bn', $organ);

        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        TranslationPreloader::load('bn', $organ, [$organ], collect([$organ]));

        expect($queries)->toBe(0);
    });
});
