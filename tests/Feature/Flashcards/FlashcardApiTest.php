<?php

declare(strict_types=1);

use App\Enums\LearningEventType;
use App\Enums\TopicType;
use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
use App\Models\FlashcardCard;
use App\Models\LearningEvent;
use App\Models\LearningMastery;
use App\Models\Organ;
use App\Models\User;
use App\Services\Progress\GamificationService;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia;

/*
| Flashcards over HTTP (handover 18, contract C4).
*/

beforeEach(function (): void {
    Carbon::setTestNow('2026-09-25 09:00:00');

    $this->student = User::factory()->create();
    $this->system = BodySystem::factory()->create();
    $this->organ = Organ::factory()->published()->for($this->system)->create(['slug' => 'heart', 'name' => 'Heart']);
    $this->structure = AnatomicalStructure::factory()->published()->for($this->organ)->create([
        'name' => 'Left Ventricle',
        'ta_term' => 'Ventriculus sinister',
        'function' => 'Pumps oxygenated blood into the aorta.',
    ]);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function cardFor(User $user, AnatomicalStructure $structure, array $attributes = []): FlashcardCard
{
    return FlashcardCard::factory()->for($user)->create([
        'structure_id' => $structure->getKey(),
        ...$attributes,
    ]);
}

it('requires authentication for every endpoint', function (): void {
    $this->getJson('/api/v1/flashcards/due')->assertUnauthorized();
    $this->getJson('/api/v1/flashcards/stats')->assertUnauthorized();
    $this->postJson('/api/v1/flashcards', ['structure_id' => 1])->assertUnauthorized();
    $this->postJson('/api/v1/flashcards/from-weak-areas')->assertUnauthorized();
    $this->postJson('/api/v1/flashcards/1/review', ['grade' => 'good'])->assertUnauthorized();
    $this->get('/review')->assertRedirect('/login');
});

it('lists due cards with the structure, the organ dto and a grade preview', function (): void {
    $card = cardFor($this->student, $this->structure);

    $response = $this->actingAs($this->student)->getJson('/api/v1/flashcards/due')->assertOk();

    $response->assertJsonPath('data.0.id', (string) $card->getKey())
        ->assertJsonPath('data.0.isNew', true)
        ->assertJsonPath('data.0.structure.id', (string) $this->structure->getKey())
        ->assertJsonPath('data.0.structure.name', 'Left Ventricle')
        ->assertJsonPath('data.0.structure.taTerm', 'Ventriculus sinister')
        ->assertJsonPath('data.0.structure.function', 'Pumps oxygenated blood into the aorta.')
        ->assertJsonPath('data.0.organ.slug', 'heart')
        ->assertJsonPath('data.0.organ.structures.0.id', (string) $this->structure->getKey())
        ->assertJsonPath('data.0.intervals.again', 600)
        ->assertJsonPath('data.0.intervals.good', 86400)
        ->assertJsonPath('data.0.intervals.easy', 4 * 86400);

    expect($response->getContent())->toCarryNoAnswerKey();
});

it('leaves out cards not yet due, other students\' cards and unpublished structures', function (): void {
    cardFor($this->student, $this->structure, ['due_at' => now()->addDay()]);
    cardFor(User::factory()->create(), $this->structure);

    $draft = AnatomicalStructure::factory()->for($this->organ)->create(['is_published' => false]);
    cardFor($this->student, $draft);

    $this->actingAs($this->student)->getJson('/api/v1/flashcards/due')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('orders the queue most overdue first and honours the limit', function (): void {
    $older = cardFor($this->student, $this->structure, ['due_at' => now()->subDays(3)]);
    $newer = cardFor($this->student, AnatomicalStructure::factory()->published()->for($this->organ)->create(), [
        'due_at' => now()->subDay(),
    ]);

    $this->actingAs($this->student)->getJson('/api/v1/flashcards/due?limit=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', (string) $older->getKey());

    $this->actingAs($this->student)->getJson('/api/v1/flashcards/due?limit=0')->assertUnprocessable();
    $this->actingAs($this->student)->getJson('/api/v1/flashcards/due?limit=500')->assertUnprocessable();

    expect($newer->exists)->toBeTrue();
});

it('adds a card once, due now', function (): void {
    $this->actingAs($this->student)
        ->postJson('/api/v1/flashcards', ['structure_id' => $this->structure->getKey()])
        ->assertCreated()
        ->assertJsonPath('data.structureId', (string) $this->structure->getKey())
        ->assertJsonPath('created', true);

    $this->actingAs($this->student)
        ->postJson('/api/v1/flashcards', ['structure_id' => $this->structure->getKey()])
        ->assertOk()
        ->assertJsonPath('created', false);

    expect(FlashcardCard::query()->where('user_id', $this->student->getKey())->count())->toBe(1);
});

it('refuses a structure that is missing, a draft, or in a draft organ', function (): void {
    $draft = AnatomicalStructure::factory()->for($this->organ)->create(['is_published' => false]);
    $draftOrgan = Organ::factory()->for($this->system)->create();
    $inDraftOrgan = AnatomicalStructure::factory()->published()->for($draftOrgan)->create();

    foreach ([999999, $draft->getKey(), $inDraftOrgan->getKey(), 'abc'] as $id) {
        $this->actingAs($this->student)
            ->postJson('/api/v1/flashcards', ['structure_id' => $id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('structure_id');
    }
});

it('grades a due card, reschedules it, logs the review and awards a little XP', function (): void {
    $card = cardFor($this->student, $this->structure);

    $this->actingAs($this->student)
        ->postJson("/api/v1/flashcards/{$card->getKey()}/review", ['grade' => 'good'])
        ->assertOk()
        ->assertJsonPath('data.card.intervalDays', 1)
        ->assertJsonPath('data.card.repetitions', 1)
        ->assertJsonPath('data.xpAwarded', GamificationService::XP_PER_FLASHCARD_REVIEW)
        ->assertJsonPath('data.xp', GamificationService::XP_PER_FLASHCARD_REVIEW)
        ->assertJsonPath('data.streakDays', 1);

    $card->refresh();

    expect($card->interval_days)->toBe(1)
        ->and($card->due_at->equalTo(now()->addDay()))->toBeTrue()
        ->and($card->last_reviewed_at)->not->toBeNull()
        ->and($this->student->fresh()->xp)->toBe(GamificationService::XP_PER_FLASHCARD_REVIEW);

    $event = LearningEvent::query()->where('user_id', $this->student->getKey())->sole();

    expect($event->event_type)->toBe(LearningEventType::FlashcardReviewed)
        ->and($event->context_type)->toBe('structure')
        ->and($event->context_id)->toBe((int) $this->structure->getKey())
        ->and($event->payload)->toBe(['grade' => 'good']);
});

it('brings a card graded again back in ten minutes', function (): void {
    $card = cardFor($this->student, $this->structure, ['repetitions' => 3, 'interval_days' => 12]);

    $this->actingAs($this->student)
        ->postJson("/api/v1/flashcards/{$card->getKey()}/review", ['grade' => 'again'])
        ->assertOk()
        ->assertJsonPath('data.card.repetitions', 0)
        ->assertJsonPath('data.card.lapses', 1);

    expect($card->fresh()->due_at->equalTo(now()->addMinutes(10)))->toBeTrue();
});

it('answers 404 for another student\'s card and for one that does not exist', function (): void {
    $theirs = cardFor(User::factory()->create(), $this->structure);

    $this->actingAs($this->student)
        ->postJson("/api/v1/flashcards/{$theirs->getKey()}/review", ['grade' => 'easy'])
        ->assertNotFound();

    $this->actingAs($this->student)
        ->postJson('/api/v1/flashcards/999999/review', ['grade' => 'easy'])
        ->assertNotFound();

    expect($theirs->fresh()->repetitions)->toBe(0);
});

it('refuses to grade a card that is not due yet', function (): void {
    $card = cardFor($this->student, $this->structure, ['due_at' => now()->addDays(2)]);

    $this->actingAs($this->student)
        ->postJson("/api/v1/flashcards/{$card->getKey()}/review", ['grade' => 'good'])
        ->assertStatus(409);

    expect(LearningEvent::query()->count())->toBe(0);
});

it('validates the grade', function (): void {
    $card = cardFor($this->student, $this->structure);

    $this->actingAs($this->student)
        ->postJson("/api/v1/flashcards/{$card->getKey()}/review", ['grade' => 'perfect'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('grade');
});

it('adds the weakest attempted structures first, then fills with unattempted ones', function (): void {
    $strong = AnatomicalStructure::factory()->published()->for($this->organ)->create(['difficulty' => 5]);
    $weak = AnatomicalStructure::factory()->published()->for($this->organ)->create(['difficulty' => 5]);
    $untried = AnatomicalStructure::factory()->published()->for($this->organ)->create(['difficulty' => 1]);

    LearningMastery::factory()->for($this->student)->forTopic(TopicType::Structure, (int) $strong->getKey())
        ->scoring(90.0)->create(['attempts' => 5, 'correct_attempts' => 5]);
    LearningMastery::factory()->for($this->student)->forTopic(TopicType::Structure, (int) $weak->getKey())
        ->scoring(20.0)->create(['attempts' => 5, 'correct_attempts' => 1]);

    $this->actingAs($this->student)
        ->postJson('/api/v1/flashcards/from-weak-areas')
        ->assertOk()
        ->assertJsonPath('data.added', 4)
        ->assertJsonPath('data.stats.total', 4)
        ->assertJsonPath('data.stats.due', 4);

    $order = FlashcardCard::query()->where('user_id', $this->student->getKey())->orderBy('id')->pluck('structure_id')->all();

    expect($order[0])->toBe((int) $weak->getKey())
        ->and($order[1])->toBe((int) $strong->getKey())
        ->and($order)->toContain((int) $untried->getKey());

    // Idempotent: nothing left to add.
    $this->actingAs($this->student)
        ->postJson('/api/v1/flashcards/from-weak-areas')
        ->assertOk()
        ->assertJsonPath('data.added', 0);
});

it('caps weak areas at ten cards', function (): void {
    AnatomicalStructure::factory()->count(14)->published()->for($this->organ)->create();

    $this->actingAs($this->student)
        ->postJson('/api/v1/flashcards/from-weak-areas')
        ->assertOk()
        ->assertJsonPath('data.added', 10);
});

it('reports deck stats with the next due time', function (): void {
    cardFor($this->student, $this->structure);
    $later = cardFor($this->student, AnatomicalStructure::factory()->published()->for($this->organ)->create(), [
        'due_at' => now()->addHours(5),
    ]);

    $this->actingAs($this->student)->getJson('/api/v1/flashcards/stats')
        ->assertOk()
        ->assertJsonPath('data.due', 1)
        ->assertJsonPath('data.total', 2)
        ->assertJsonPath('data.reviewedToday', 0)
        ->assertJsonPath('data.nextDueAt', $later->due_at->toIso8601String());
});

it('counts reviews done today', function (): void {
    $card = cardFor($this->student, $this->structure);

    $this->actingAs($this->student)->postJson("/api/v1/flashcards/{$card->getKey()}/review", ['grade' => 'hard']);

    $this->actingAs($this->student)->getJson('/api/v1/flashcards/stats')
        ->assertJsonPath('data.reviewedToday', 1)
        ->assertJsonPath('data.due', 0);
});

it('renders the review page with the deck stats', function (): void {
    cardFor($this->student, $this->structure);

    $this->actingAs($this->student)->get('/review')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Review/Index')
            ->where('stats.due', 1)
            ->where('stats.total', 1)
        );
});
