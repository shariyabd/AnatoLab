<?php

declare(strict_types=1);

use App\Enums\AssessmentMode;
use App\Enums\AssessmentScope;
use App\Enums\AssessmentStatus;
use App\Enums\TourProgressStatus;
use App\Enums\TourStopKind;
use App\Models\AnatomyPathway;
use App\Models\AssessmentSession;
use App\Models\Organ;
use App\Models\Question;
use App\Models\Tour;
use App\Models\TourProgress;
use App\Models\TourStop;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
| Handover 31, phase 1: the four tour tables, their models and enums.
*/

it('rolls the four tour migrations down and up again cleanly', function (): void {
    $files = [
        '2026_12_09_310030_create_tour_progress_table.php',
        '2026_12_09_310020_create_tour_questions_table.php',
        '2026_12_09_310010_create_tour_stops_table.php',
        '2026_12_09_310000_create_tours_table.php',
    ];
    $migrations = array_map(static fn (string $file): object => require database_path("migrations/{$file}"), $files);

    foreach ($migrations as $migration) {
        $migration->down();
    }

    foreach (['tours', 'tour_stops', 'tour_questions', 'tour_progress'] as $table) {
        expect(Schema::hasTable($table))->toBeFalse();
    }

    foreach (array_reverse($migrations) as $migration) {
        $migration->up();
    }

    expect(Schema::hasColumns('tours', ['slug', 'organ_id', 'title', 'summary', 'aliases', 'is_published', 'position']))->toBeTrue()
        ->and(Schema::hasColumns('tour_stops', ['tour_id', 'position', 'key', 'kind', 'title', 'intro', 'pathway_id', 'structure_slugs', 'health_topics', 'estimated_seconds']))->toBeTrue()
        ->and(Schema::hasColumns('tour_questions', ['tour_id', 'question_id', 'position']))->toBeTrue()
        ->and(Schema::hasColumns('tour_progress', ['user_id', 'tour_id', 'status', 'current_stop_key', 'completed_stop_keys', 'assessment_session_id', 'started_at', 'completed_at']))->toBeTrue();
});

it('rejects a duplicate stop position or key within a tour, but not across tours', function (): void {
    $tour = Tour::factory()->create();
    TourStop::factory()->for($tour)->create(['position' => 1, 'key' => 'chambers']);

    expect(fn () => TourStop::factory()->for($tour)->create(['position' => 1, 'key' => 'valves']))
        ->toThrow(QueryException::class);
    expect(fn () => TourStop::factory()->for($tour)->create(['position' => 2, 'key' => 'chambers']))
        ->toThrow(QueryException::class);

    TourStop::factory()->for(Tour::factory())->create(['position' => 1, 'key' => 'chambers']);

    expect(TourStop::query()->count())->toBe(2);
});

it('rejects a duplicate tour slug, question in a tour, and progress row per student', function (): void {
    $tour = Tour::factory()->create(['slug' => 'heart-tour']);
    $question = Question::factory()->create();
    $tour->questions()->attach($question->id, ['position' => 1]);
    $user = User::factory()->create();
    TourProgress::query()->create([
        'user_id' => $user->id, 'tour_id' => $tour->id, 'status' => TourProgressStatus::InProgress,
        'completed_stop_keys' => [], 'started_at' => now(),
    ]);

    expect(fn () => Tour::factory()->create(['slug' => 'heart-tour']))->toThrow(QueryException::class);
    expect(fn () => $tour->questions()->attach($question->id, ['position' => 2]))->toThrow(QueryException::class);
    expect(fn () => TourProgress::query()->create([
        'user_id' => $user->id, 'tour_id' => $tour->id, 'status' => TourProgressStatus::InProgress,
        'completed_stop_keys' => [], 'started_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('relates tours, stops, questions and progress, with casts and translations', function (): void {
    $organ = Organ::factory()->create();
    $pathway = AnatomyPathway::factory()->create();
    $tour = Tour::factory()->published()->create([
        'organ_id' => $organ->id,
        'title' => 'The heart in five minutes',
        'aliases' => ['en' => ['heart tour'], 'bn' => ['হৃৎপিণ্ডের ট্যুর']],
    ]);
    Tour::factory()->create();
    $tour->setTranslations('bn', ['title' => 'পাঁচ মিনিটে হৃৎপিণ্ড']);

    $second = TourStop::factory()->for($tour)->create(['position' => 2, 'key' => 'flow', 'kind' => TourStopKind::Pathway, 'pathway_id' => $pathway->id]);
    $first = TourStop::factory()->for($tour)->structures(['left-atrium', 'aorta'])->create(['position' => 1, 'key' => 'chambers']);
    $first->setTranslations('bn', ['title' => 'প্রকোষ্ঠ']);

    [$q1, $q2] = Question::factory()->count(2)->create()->all();
    $tour->questions()->attach([$q2->id => ['position' => 1], $q1->id => ['position' => 2]]);

    $user = User::factory()->create();
    $session = new AssessmentSession([
        'mode' => AssessmentMode::Practice, 'scope_type' => AssessmentScope::Organ, 'title' => 'x',
        'question_count' => 2, 'pass_mark' => 70, 'started_at' => now(),
    ]);
    $session->uuid = (string) Str::uuid();
    $session->user_id = $user->id;
    $session->status = AssessmentStatus::InProgress;
    $session->save();

    $progress = TourProgress::query()->create([
        'user_id' => $user->id, 'tour_id' => $tour->id, 'status' => TourProgressStatus::InProgress,
        'current_stop_key' => 'chambers', 'completed_stop_keys' => ['chambers'],
        'assessment_session_id' => $session->id, 'started_at' => now(),
    ]);

    $fresh = Tour::query()->published()->sole();

    expect($fresh->is($tour))->toBeTrue()
        ->and($fresh->organ->is($organ))->toBeTrue()
        ->and($fresh->stops->pluck('key')->all())->toBe(['chambers', 'flow'])
        ->and($fresh->questions->pluck('id')->all())->toBe([$q2->id, $q1->id])
        ->and($fresh->aliases)->toBe(['en' => ['heart tour'], 'bn' => ['হৃৎপিণ্ডের ট্যুর']])
        ->and($fresh->translated('title', 'bn'))->toBe('পাঁচ মিনিটে হৃৎপিণ্ড')
        ->and($fresh->translated('title', 'en'))->toBe('The heart in five minutes')
        ->and($first->fresh()?->kind)->toBe(TourStopKind::Structures)
        ->and($first->fresh()?->structure_slugs)->toBe(['left-atrium', 'aorta'])
        ->and($first->fresh()?->translated('title', 'bn'))->toBe('প্রকোষ্ঠ')
        ->and($second->pathway?->is($pathway))->toBeTrue()
        ->and($second->tour->is($tour))->toBeTrue();

    $progress = $progress->fresh();

    expect($progress?->status)->toBe(TourProgressStatus::InProgress)
        ->and($progress?->completed_stop_keys)->toBe(['chambers'])
        ->and($progress?->user->is($user))->toBeTrue()
        ->and($progress?->tour->is($tour))->toBeTrue()
        ->and($progress?->assessmentSession?->is($session))->toBeTrue();

    $session->delete();
    expect($progress?->fresh()?->assessment_session_id)->toBeNull();

    $pathway->delete();
    expect($second->fresh()?->pathway_id)->toBeNull();

    $organ->delete();
    expect(Tour::query()->whereKey($tour->id)->exists())->toBeFalse()
        ->and(TourStop::query()->where('tour_id', $tour->id)->exists())->toBeFalse()
        ->and(TourProgress::query()->where('tour_id', $tour->id)->exists())->toBeFalse();
});

it('has the same keys and placeholders in the English and Bangla tours catalogs', function (): void {
    $flatten = static function (array $tree, string $prefix = '') use (&$flatten): array {
        $out = [];
        foreach ($tree as $key => $value) {
            $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";
            $out += is_array($value) ? $flatten($value, $path) : [$path => (string) $value];
        }

        return $out;
    };
    $read = static fn (string $locale): array => json_decode((string) file_get_contents(lang_path("{$locale}/ui/tours.json")), true, 512, JSON_THROW_ON_ERROR);
    $en = $flatten($read('en'));
    $bn = $flatten($read('bn'));

    expect(array_keys($bn))->toEqualCanonicalizing(array_keys($en));

    foreach ($en as $key => $text) {
        preg_match_all('/\{(\w+)\}/', $text, $enParams);
        preg_match_all('/\{(\w+)\}/', $bn[$key], $bnParams);
        expect(array_unique($bnParams[1]))->toEqualCanonicalizing(array_unique($enParams[1]));
        expect(trim($bn[$key]))->not->toBe('');
    }

    expect($en['health.disclaimer'])->toBe('Educational information, not medical advice.');
});
