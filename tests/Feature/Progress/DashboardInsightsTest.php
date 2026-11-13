<?php

declare(strict_types=1);

use App\Enums\LearningEventType;
use App\Enums\TopicType;
use App\Models\AnatomicalStructure;
use App\Models\Attempt;
use App\Models\BodySystem;
use App\Models\FlashcardCard;
use App\Models\LearningEvent;
use App\Models\LearningMastery;
use App\Models\Organ;
use App\Models\Question;
use App\Models\User;
use App\Services\Progress\AnalyticsService;
use Carbon\CarbonImmutable;
use Database\Seeders\ExtendedAchievementSeeder;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia;

/*
| The dashboard's deferred tier (handover 18): heatmap, accuracy trend, weak
| structures, badge catalogue and flashcard deck.
*/

beforeEach(function (): void {
    Carbon::setTestNow('2026-09-25 12:00:00'); // a Friday

    $this->student = User::factory()->create();
    $this->organ = Organ::factory()->published()->for(BodySystem::factory())->create(['slug' => 'heart', 'name' => 'Heart']);
    $this->structure = AnatomicalStructure::factory()->published()->for($this->organ)->create(['name' => 'Aorta']);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

it('defers the insights and loads them on the partial request', function (): void {
    $this->seed(ExtendedAchievementSeeder::class);

    $this->actingAs($this->student)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Dashboard')
            ->has('progress')
            ->missing('insights')
            ->loadDeferredProps(fn (AssertableInertia $reload): AssertableInertia => $reload
                ->has('insights.activity', 12 * 7 - 2)
                ->has('insights.accuracy', AnalyticsService::ACCURACY_DAYS)
                ->has('insights.achievements', 5)
                ->where('insights.achievements.0.earned', false)
                ->has('insights.achievements.0.progress')
                ->where('insights.flashcards.due', 0)
                ->where('insights.weakStructures', [])
            )
        );
});

it('builds a Monday-aligned heatmap ending today', function (): void {
    LearningEvent::query()->create([
        'user_id' => $this->student->getKey(),
        'event_type' => LearningEventType::OrganViewed,
        'occurred_at' => now(),
        'created_at' => now(),
    ]);
    LearningEvent::query()->create([
        'user_id' => $this->student->getKey(),
        'event_type' => LearningEventType::OrganViewed,
        'occurred_at' => now()->subHours(2),
        'created_at' => now(),
    ]);

    $days = app(AnalyticsService::class)->activityHeatmap($this->student, CarbonImmutable::now());

    expect(CarbonImmutable::parse($days[0]['date'])->isMonday())->toBeTrue()
        ->and(end($days))->toBe(['date' => '2026-09-25', 'count' => 2])
        ->and(array_sum(array_column($days, 'count')))->toBe(2);
});

it('reports accuracy per day without naming a question', function (): void {
    $question = Question::factory()->published()->create(['organ_id' => $this->organ->getKey()]);

    foreach ([true, true, false] as $correct) {
        $attempt = Attempt::factory()->for($this->student)->for($question)->create();
        $attempt->is_correct = $correct;
        $attempt->save();
    }

    $trend = app(AnalyticsService::class)->accuracyTrend($this->student, CarbonImmutable::now());

    expect($trend)->toHaveCount(14)
        ->and(end($trend))->toBe(['date' => '2026-09-25', 'attempts' => 3, 'correct' => 2])
        ->and($trend[0]['attempts'])->toBe(0);

    $response = $this->actingAs($this->student)->get('/dashboard', [
        'X-Inertia' => 'true',
        'X-Inertia-Partial-Component' => 'Dashboard',
        'X-Inertia-Partial-Data' => 'insights',
    ]);

    expect($response->getContent())->toCarryNoAnswerKey();
});

it('lists the weakest attempted structures with their action links', function (): void {
    $strong = AnatomicalStructure::factory()->published()->for($this->organ)->create(['name' => 'Septum']);

    LearningMastery::factory()->for($this->student)->forTopic(TopicType::Structure, (int) $this->structure->getKey())
        ->scoring(15.0)->create(['attempts' => 4, 'correct_attempts' => 1]);
    LearningMastery::factory()->for($this->student)->forTopic(TopicType::Structure, (int) $strong->getKey())
        ->scoring(80.0)->create(['attempts' => 4, 'correct_attempts' => 4]);

    FlashcardCard::factory()->for($this->student)->create(['structure_id' => $this->structure->getKey()]);

    $id = (string) $this->structure->getKey();

    $this->actingAs($this->student)
        ->get('/dashboard')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->loadDeferredProps(fn (AssertableInertia $reload): AssertableInertia => $reload
                ->has('insights.weakStructures', 2)
                ->where('insights.weakStructures.0.name', 'Aorta')
                ->where('insights.weakStructures.0.organSlug', 'heart')
                ->where('insights.weakStructures.0.inDeck', true)
                ->where('insights.weakStructures.0.exploreHref', "/explore/heart?structure={$id}")
                ->where('insights.weakStructures.1.name', 'Septum')
                ->where('insights.weakStructures.1.inDeck', false)
                ->where('insights.flashcards.due', 1)
            )
        );
});

it('keeps each student\'s insights to themselves', function (): void {
    $other = User::factory()->create();

    LearningMastery::factory()->for($other)->forTopic(TopicType::Structure, (int) $this->structure->getKey())
        ->scoring(5.0)->create(['attempts' => 4, 'correct_attempts' => 0]);
    FlashcardCard::factory()->for($other)->create(['structure_id' => $this->structure->getKey()]);

    $this->actingAs($this->student)
        ->get('/dashboard')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->loadDeferredProps(fn (AssertableInertia $reload): AssertableInertia => $reload
                ->where('insights.weakStructures', [])
                ->where('insights.flashcards.total', 0)
            )
        );
});
