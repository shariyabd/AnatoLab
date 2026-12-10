<?php

declare(strict_types=1);

use App\Enums\TourStopKind;
use App\Models\AnatomyPathway;
use App\Models\HealthStatement;
use App\Models\Question;
use App\Models\RedFlag;
use App\Models\Tour;
use App\Models\TourStop;
use Database\Seeders\TourSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\Feature\Tours\TourContent;

/*
| Handover 31, phase 2: the seeded five-minute heart tour.
*/

beforeEach(function (): void {
    TourContent::seed($this);
});

it('seeds the heart tour with seven stops and four closing questions, in order', function (): void {
    $tour = TourContent::heartTour();

    expect($tour->is_published)->toBeTrue()
        ->and($tour->organ->slug)->toBe('heart')
        ->and($tour->title)->toBe('The heart in five minutes')
        ->and($tour->translated('title', 'bn'))->toBe('পাঁচ মিনিটে হৃৎপিণ্ড')
        ->and($tour->aliases)->toBe([
            'en' => ['heart tour', 'explore the heart in five minutes', 'tour of the heart'],
            'bn' => ['হৃৎপিণ্ডের ট্যুর', 'পাঁচ মিনিটে হৃৎপিণ্ড'],
        ]);

    $stops = $tour->stops()->with('pathway')->get();

    expect($stops->map(fn (TourStop $s): array => [$s->position, $s->key, $s->kind, $s->estimated_seconds])->all())->toBe([
        [1, 'chambers', TourStopKind::Structures, 55],
        [2, 'valves', TourStopKind::Structures, 30],
        [3, 'vessels', TourStopKind::Structures, 40],
        [4, 'blood-flow', TourStopKind::Pathway, 70],
        [5, 'function', TourStopKind::Story, 35],
        [6, 'health', TourStopKind::Health, 25],
        [7, 'check', TourStopKind::Assessment, 45],
    ]);

    expect($stops[0]->structure_slugs)->toBe(['right-atrium', 'right-ventricle', 'left-atrium', 'left-ventricle'])
        ->and($stops[1]->structure_slugs)->toBe(['mitral-valve'])
        ->and($stops[1]->intro)->toBe('The heart has four valves. This model marks one of them, the mitral valve. You will pass the other three on the blood-flow route.')
        ->and($stops[1]->translated('intro', 'bn'))->toBe('হৃৎপিণ্ডে চারটি কপাটিকা আছে। এই মডেলে চিহ্নিত আছে একটি — মাইট্রাল কপাটিকা। বাকি তিনটি রক্তপ্রবাহের পথে দেখা যাবে।')
        ->and($stops[2]->structure_slugs)->toBe(['aorta', 'pulmonary-trunk', 'superior-vena-cava'])
        ->and($stops[3]->pathway?->slug)->toBe('systemic-circulation')
        ->and($stops[5]->health_topics)->toBe(['healthy_habits', 'prevention'])
        ->and($stops->map(fn (TourStop $s): mixed => $s->translated('title', 'bn'))->all())->toBe([
            'প্রকোষ্ঠ', 'কপাটিকা', 'প্রধান রক্তনালি', 'রক্তপ্রবাহ', 'হৃৎপিণ্ডের কাজ', 'স্বাস্থ্য বিষয়ক ধারণা', 'ছোট যাচাই',
        ]);

    expect($tour->questions->pluck('question')->all())->toBe([
        'How many chambers does the human heart have?',
        'Find the valve between the left atrium and the left ventricle.',
        'Which vessel carries oxygenated blood from the heart to the rest of the body?',
        'Which chamber receives oxygenated blood returning from the lungs?',
    ])->and($tour->questions->pluck('pivot.position')->map(fn (mixed $p): int => (int) $p)->all())->toBe([1, 2, 3, 4])
        ->and($tour->questions->every(fn (Question $q): bool => $q->organ_id === $tour->organ_id))->toBeTrue();
});

it('is idempotent: a second run changes no row count', function (): void {
    $counts = static fn (): array => [
        Tour::query()->count(),
        TourStop::query()->count(),
        DB::table('tour_questions')->count(),
        DB::table('content_translations')->count(),
    ];
    $before = $counts();

    $this->seed(TourSeeder::class);

    expect($counts())->toBe($before)
        ->and(TourContent::heartTour()->stops->pluck('key')->all())
        ->toBe(['chambers', 'valves', 'vessels', 'blood-flow', 'function', 'health', 'check']);
});

it('skips a question missing from the bank with a warning instead of failing', function (): void {
    Question::query()->where('question', 'Which chamber receives oxygenated blood returning from the lungs?')->delete();
    Log::spy();

    $this->seed(TourSeeder::class);

    expect(TourContent::heartTour()->questions->pluck('question')->all())->toBe([
        'How many chambers does the human heart have?',
        'Find the valve between the left atrium and the left ventricle.',
        'Which vessel carries oxygenated blood from the heart to the rest of the body?',
    ]);
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message): bool => str_contains($message, 'Which chamber receives oxygenated blood'));
});

it('skips a stop whose pathway or structures do not resolve, never inventing one', function (): void {
    AnatomyPathway::query()->where('slug', 'systemic-circulation')->delete();
    Log::spy();

    $this->seed(TourSeeder::class);

    expect(TourContent::heartTour()->stops->pluck('key')->all())
        ->toBe(['chambers', 'valves', 'vessels', 'function', 'health', 'check']);
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message): bool => str_contains($message, 'systemic-circulation'));
});

it('creates no health statement or red flag', function (): void {
    $statements = HealthStatement::query()->count();
    $flags = RedFlag::query()->count();

    $this->seed(TourSeeder::class);
    DB::table('tours')->delete();
    $this->seed(TourSeeder::class);

    expect(HealthStatement::query()->count())->toBe($statements)
        ->and(RedFlag::query()->count())->toBe($flags);
});
