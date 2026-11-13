<?php

declare(strict_types=1);

use App\Enums\LearningEventType;
use App\Models\Achievement;
use App\Models\AnatomicalStructure;
use App\Models\LearningEvent;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Organ;
use App\Models\User;
use App\Models\UserAchievement;
use App\Services\Progress\GamificationService;
use Carbon\CarbonImmutable;
use Database\Seeders\ExtendedAchievementSeeder;

/*
| Handover 18's badges, their evaluation, and the catalogue with progress.
*/

function extNow(): CarbonImmutable
{
    return CarbonImmutable::parse('2026-09-25 12:00:00');
}

function extEvent(User $user, LearningEventType $type, ?string $contextType, ?int $contextId, ?CarbonImmutable $at = null): void
{
    LearningEvent::query()->create([
        'user_id' => $user->getKey(),
        'event_type' => $type,
        'context_type' => $contextType,
        'context_id' => $contextId,
        'occurred_at' => $at ?? extNow(),
        'created_at' => $at ?? extNow(),
    ]);
}

function extEarned(User $user): array
{
    return UserAchievement::query()->forUser($user)->with('achievement')->get()
        ->map(static fn (UserAchievement $row): string => $row->achievement->slug)
        ->sort()->values()->all();
}

beforeEach(function (): void {
    $this->seed(ExtendedAchievementSeeder::class);
    $this->service = app(GamificationService::class);
    $this->student = User::factory()->create();
});

it('seeds five badges idempotently', function (): void {
    $this->seed(ExtendedAchievementSeeder::class);

    expect(Achievement::query()->pluck('slug')->sort()->values()->all())
        ->toBe(['cartographer', 'first-look', 'flash-fluent', 'scholar', 'week-warrior']);
});

it('awards First Look for the first structure explored', function (): void {
    $structure = AnatomicalStructure::factory()->published()->create();

    $this->service->sync($this->student, extNow());
    expect(extEarned($this->student))->toBe([]);

    extEvent($this->student, LearningEventType::StructureSelected, 'structure', (int) $structure->getKey());
    $this->service->sync($this->student, extNow());

    expect(extEarned($this->student))->toContain('first-look');
});

it('awards Cartographer only once every published organ has been opened', function (): void {
    $heart = Organ::factory()->published()->create();
    $lungs = Organ::factory()->published()->create();
    Organ::factory()->create(); // a draft does not count

    extEvent($this->student, LearningEventType::OrganViewed, 'organ', (int) $heart->getKey());
    $this->service->sync($this->student, extNow());
    expect(extEarned($this->student))->not->toContain('cartographer');

    extEvent($this->student, LearningEventType::OrganViewed, 'organ', (int) $lungs->getKey());
    $this->service->sync($this->student, extNow());
    expect(extEarned($this->student))->toContain('cartographer');
});

it('never awards Cartographer when nothing is published', function (): void {
    $this->service->sync($this->student, extNow());

    expect(extEarned($this->student))->not->toContain('cartographer');
});

it('awards Flash Fluent at fifty reviews', function (): void {
    foreach (range(1, 49) as $ignored) {
        extEvent($this->student, LearningEventType::FlashcardReviewed, 'structure', 1);
    }

    $this->service->sync($this->student, extNow());
    expect(extEarned($this->student))->not->toContain('flash-fluent');

    extEvent($this->student, LearningEventType::FlashcardReviewed, 'structure', 1);
    $this->service->sync($this->student, extNow());
    expect(extEarned($this->student))->toContain('flash-fluent');
});

it('awards Week Warrior for seven consecutive days', function (): void {
    foreach (range(0, 6) as $daysAgo) {
        extEvent($this->student, LearningEventType::OrganViewed, null, null, extNow()->subDays($daysAgo));
    }

    $this->service->sync($this->student, extNow());

    expect(extEarned($this->student))->toContain('week-warrior');
});

it('awards Scholar at five completed lessons', function (): void {
    foreach (range(1, 5) as $ignored) {
        LessonProgress::query()->create([
            'user_id' => $this->student->getKey(),
            'lesson_id' => Lesson::factory()->published()->create()->getKey(),
            'status' => 'completed',
            'progress_percent' => 100,
            'completed_at' => extNow(),
        ]);
    }

    $this->service->sync($this->student, extNow());

    expect(extEarned($this->student))->toContain('scholar');
});

it('counts flashcard reviews toward XP', function (): void {
    foreach (range(1, 3) as $ignored) {
        extEvent($this->student, LearningEventType::FlashcardReviewed, 'structure', 1);
    }

    expect($this->service->calculateXp($this->student))->toBe(3 * GamificationService::XP_PER_FLASHCARD_REVIEW);
});

it('lists every badge with progress toward the locked ones', function (): void {
    foreach (range(1, 12) as $ignored) {
        extEvent($this->student, LearningEventType::FlashcardReviewed, 'structure', 1);
    }

    $structure = AnatomicalStructure::factory()->published()->create();
    extEvent($this->student, LearningEventType::StructureSelected, 'structure', (int) $structure->getKey());
    $this->service->sync($this->student, extNow());

    $catalogue = collect($this->service->catalogue($this->student, extNow()))->keyBy(
        static fn ($status): string => $status->achievement->slug
    );

    expect($catalogue)->toHaveCount(5)
        ->and($catalogue['first-look']->earned())->toBeTrue()
        ->and($catalogue['first-look']->percent())->toBe(100)
        ->and($catalogue['flash-fluent']->earned())->toBeFalse()
        ->and($catalogue['flash-fluent']->current)->toBe(12.0)
        ->and($catalogue['flash-fluent']->target)->toBe(50.0)
        ->and($catalogue['flash-fluent']->percent())->toBe(24);

    // Earned first.
    expect($this->service->catalogue($this->student, extNow())[0]->achievement->slug)->toBe('first-look');
});

it('shows a malformed badge locked with no progress, and never awards it', function (): void {
    Achievement::factory()->create([
        'slug' => 'broken',
        'criteria' => ['type' => 'flashcard_reviews'],
    ]);

    $this->service->sync($this->student, extNow());

    $broken = collect($this->service->catalogue($this->student, extNow()))
        ->first(static fn ($status): bool => $status->achievement->slug === 'broken');

    expect($broken->earned())->toBeFalse()
        ->and($broken->target)->toBeNull()
        ->and(extEarned($this->student))->not->toContain('broken');
});
