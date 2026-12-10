<?php

declare(strict_types=1);

use App\Enums\HealthTopicType;
use App\Enums\LearningMode;
use App\Http\Resources\Demo\DemonstrationScriptResource;
use App\Models\AnatomicalStructure;
use App\Models\User;
use App\Services\Demo\DemonstrationScriptBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\Tours\TourContent;
use Tests\Feature\Tours\TourFixtures;

/*
| Handover 31, phase 3: composing a stored tour into a TourDto for one student.
*/

beforeEach(function (): void {
    TourContent::seed($this);
    $this->heart = TourContent::organ('heart');
    $this->user = User::factory()->create()->refresh();
});

/**
 * @return array<string, array<string, mixed>>
 */
function stopsByKey(array $tour): array
{
    return collect($tour['stops'])->keyBy('key')->all();
}

function structureIdOnHeart(string $slug): string
{
    return (string) AnatomicalStructure::query()
        ->where('organ_id', TourContent::organ('heart')->id)
        ->where('slug', $slug)
        ->sole()
        ->getKey();
}

it('composes the heart tour in English from demonstrations, the story and the question set', function (): void {
    $this->getJson(route('api.v1.tours.show', 'heart-in-five-minutes'))->assertUnauthorized();

    $response = $this->actingAs($this->user)
        ->getJson(route('api.v1.tours.show', 'heart-in-five-minutes'))
        ->assertOk()
        ->assertJsonPath('data.slug', 'heart-in-five-minutes')
        ->assertJsonPath('data.title', 'The heart in five minutes')
        ->assertJsonPath('data.organSlug', 'heart')
        ->assertJsonPath('data.progress', [
            'status' => null, 'currentStopKey' => null, 'completedStopKeys' => [],
            'assessmentSessionId' => null, 'completedAt' => null,
        ]);

    $tour = $response->json('data');
    $stops = stopsByKey($tour);

    expect(array_keys($stops))->toBe(['chambers', 'valves', 'vessels', 'blood-flow', 'function', 'health', 'check']);

    // Chambers: one focus per chamber, in the authored order.
    $focused = collect($stops['chambers']['script']['steps'])
        ->flatMap(fn (array $step): array => $step['actions'] ?? [])
        ->where('type', 'focus')
        ->pluck('structureId')
        ->all();
    expect($stops['chambers']['available'])->toBeTrue()
        ->and($focused)->toBe(array_map(structureIdOnHeart(...), ['right-atrium', 'right-ventricle', 'left-atrium', 'left-ventricle']));

    // Valves: the anatomy intro, then the mitral valve.
    expect($stops['valves']['script']['steps'][0])->toBe([
        'kind' => 'explain',
        'text' => 'The heart has four valves. This model marks one of them, the mitral valve. You will pass the other three on the blood-flow route.',
    ]);

    // Blood flow: handover 30's systemic-circulation script, intro in front.
    $expected = (new DemonstrationScriptResource(
        app(DemonstrationScriptBuilder::class)->fromPathway('systemic-circulation', $this->heart, 'en'),
    ))->toArray(Request::create('/'));
    $flow = $stops['blood-flow']['script'];
    expect($flow['pathwaySlug'])->toBe('systemic-circulation')
        ->and($flow['steps'][0]['kind'])->toBe('explain')
        ->and($flow['steps'][0]['text'])->toStartWith('Now follow the blood')
        ->and(array_slice($flow['steps'], 1))->toBe($expected['steps']);

    // Function: the organ's own story, one narration step.
    expect($stops['function']['available'])->toBeTrue()
        ->and($stops['function']['script']['steps'])->toHaveCount(1)
        ->and($stops['function']['script']['steps'][0]['text'])->toStartWith('The heart is two pumps');

    // Health: nothing approved today, so unavailable with no content at all.
    expect($stops['health'])->toBe([
        'key' => 'health', 'kind' => 'health', 'title' => 'Common health concepts',
        'estimatedSeconds' => 25, 'available' => false, 'script' => null,
    ]);

    expect($stops['check']['available'])->toBeTrue()
        ->and($stops['check']['questionCount'])->toBe(4)
        ->and($stops['check']['script'])->toBeNull();

    // The total covers available stops only: 55 + 30 + 40 + 70 + 35 + 45.
    expect($tour['estimatedSeconds'])->toBe(275)
        ->and($tour['stopCount'])->toBe(6);
});

it('never sends an answer key', function (): void {
    $raw = $this->actingAs($this->user)
        ->getJson(route('api.v1.tours.show', 'heart-in-five-minutes'))
        ->assertOk()
        ->getContent();

    foreach (['is_correct', 'correct_option_id', 'correct_structure_id', 'correct_sequence', 'isCorrect', 'correctOptionId', 'correctStructureId'] as $key) {
        expect($raw)->not->toContain($key);
    }

    expect(json_decode((string) $raw, true))->toCarryNoAnswerKey();
});

it('shows approved health statements with their source once a human approves one, and never a draft', function (): void {
    TourFixtures::statement($this->heart, HealthTopicType::HealthyHabits, approved: false, body: 'Draft fixture, never shown.');
    $approved = TourFixtures::statement($this->heart, HealthTopicType::Prevention, approved: true, body: 'Approved fixture statement.');

    $tour = $this->actingAs($this->user)
        ->getJson(route('api.v1.tours.show', 'heart-in-five-minutes'))
        ->assertOk()
        ->json('data');
    $health = stopsByKey($tour)['health'];

    expect($health['available'])->toBeTrue()
        ->and($health['script'])->toBeNull()
        ->and($health['statements'])->toBe([[
            'id' => $approved->id,
            'body' => 'Approved fixture statement.',
            'source' => [
                'title' => $approved->source->title,
                'publisher' => $approved->source->publisher,
                'url' => $approved->source->url,
            ],
        ]])
        ->and($tour['estimatedSeconds'])->toBe(300)
        ->and(json_encode($tour))->not->toContain('Draft fixture');
});

it('uses explorer descriptions for an explorer-mode student', function (): void {
    $explorer = User::factory()->create(['learning_mode' => LearningMode::Explorer])->refresh();
    $chambers = ['right-atrium', 'right-ventricle', 'left-atrium', 'left-ventricle'];

    $texts = collect(stopsByKey($this->actingAs($explorer)
        ->getJson(route('api.v1.tours.show', 'heart-in-five-minutes'))
        ->json('data'))['chambers']['script']['steps'])
        ->where('kind', 'action')
        ->pluck('text')
        ->filter()
        ->values()
        ->all();

    $expected = array_map(function (string $slug): string {
        $structure = AnatomicalStructure::query()->where('organ_id', $this->heart->id)->where('slug', $slug)->sole();
        $explorer = $structure->translated('explorer_description', 'en');

        return is_string($explorer) && trim($explorer) !== '' ? trim($explorer) : trim((string) $structure->translated('description', 'en'));
    }, $chambers);

    expect($texts)->toBe($expected)
        ->and(AnatomicalStructure::query()->where('organ_id', $this->heart->id)->whereIn('slug', $chambers)->whereNotNull('explorer_description')->count())
        ->toBeGreaterThan(0);
});

it('composes every title and script text in Bangla for a bn student', function (): void {
    $student = User::factory()->create(['locale' => 'bn'])->refresh();

    $tour = $this->actingAs($student)
        ->getJson(route('api.v1.tours.show', 'heart-in-five-minutes'))
        ->assertOk()
        ->json('data');

    $texts = [$tour['title'], $tour['summary']];

    foreach ($tour['stops'] as $stop) {
        $texts[] = $stop['title'];

        foreach ($stop['script']['steps'] ?? [] as $step) {
            if (isset($step['text'])) {
                $texts[] = $step['text'];
            }
        }

        $texts[] = $stop['script']['title'] ?? null;
    }

    $texts = array_values(array_filter($texts, fn (?string $text): bool => $text !== null));

    expect($tour['title'])->toBe('পাঁচ মিনিটে হৃৎপিণ্ড')
        ->and(count($texts))->toBeGreaterThan(20);

    foreach ($texts as $text) {
        expect(preg_match('/\p{Bengali}/u', $text))->toBe(1, "Not Bangla: {$text}");
    }
});

it('lists published tours, filtered by organ, and 404s an unknown or unpublished tour', function (): void {
    $this->actingAs($this->user);

    $this->getJson(route('api.v1.tours.index'))
        ->assertOk()
        ->assertExactJson(['data' => [[
            'slug' => 'heart-in-five-minutes',
            'title' => 'The heart in five minutes',
            'summary' => TourContent::heartTour()->summary,
            'organSlug' => 'heart',
            'estimatedSeconds' => 275,
            'stopCount' => 6,
        ]]]);

    expect($this->getJson(route('api.v1.tours.index', ['organ' => 'heart']))->json('data'))->toHaveCount(1)
        ->and($this->getJson(route('api.v1.tours.index', ['organ' => 'lungs']))->json('data'))->toBe([])
        ->and($this->getJson(route('api.v1.tours.index', ['organ' => 'no-such-organ']))->json('data'))->toBe([]);

    $this->getJson(route('api.v1.tours.show', 'no-such-tour'))->assertNotFound();

    TourContent::heartTour()->forceFill(['is_published' => false])->save();

    $this->getJson(route('api.v1.tours.show', 'heart-in-five-minutes'))->assertNotFound();
    $this->get(route('tours.show', 'heart-in-five-minutes'))->assertNotFound();
    expect($this->getJson(route('api.v1.tours.index'))->json('data'))->toBe([]);
});

it('renders the Inertia pages with the tour, and the organ the way Explore does', function (): void {
    $this->actingAs($this->user);

    $this->get(route('tours.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Tours/Index')
            ->has('tours', 1)
            ->where('tours.0.slug', 'heart-in-five-minutes'));

    $this->get(route('tours.show', 'heart-in-five-minutes'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Tours/Show')
            ->where('tour.slug', 'heart-in-five-minutes')
            ->has('tour.stops', 7)
            ->where('organ.slug', 'heart')
            ->has('organ.structures'));

    $page = $this->get(route('tours.show', 'heart-in-five-minutes'))->viewData('page');
    expect(Arr::get($page, 'props.organ.structures'))->toBeArray()->not->toBeEmpty();
});
