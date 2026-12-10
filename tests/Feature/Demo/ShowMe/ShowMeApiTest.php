<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Enums\LearningEventType;
use App\Http\Resources\Demo\DemonstrationScriptResource;
use App\Models\AnatomyPathway;
use App\Models\LearningEvent;
use App\Models\User;
use App\Services\Demo\DemonstrationScriptBuilder;
use Illuminate\Http\Request;
use Tests\Feature\Demo\ShowMe\ShowMeContent;
use Tests\Support\RecordingProvider;

/*
| Handover 30 phase 3: the four show-me endpoints.
*/

beforeEach(function (): void {
    ShowMeContent::seed($this);
    $this->heart = ShowMeContent::organ('heart');
    $this->user = User::factory()->create();
});

it('serves the phase 2 script for a pathway, 404s what the heart cannot show, and guards its input', function (): void {
    $expected = (new DemonstrationScriptResource(
        app(DemonstrationScriptBuilder::class)->fromPathway('systemic-circulation', $this->heart, 'en'),
    ))->toArray(Request::create('/'));

    $this->postJson(route('api.v1.show-me'), ['organ_slug' => 'heart', 'pathway_slug' => 'systemic-circulation'])
        ->assertUnauthorized();

    $this->actingAs($this->user);

    $this->postJson(route('api.v1.show-me'), ['organ_slug' => 'heart', 'pathway_slug' => 'systemic-circulation'])
        ->assertOk()
        ->assertExactJson(['data' => $expected]);

    $this->postJson(route('api.v1.show-me'), ['organ_slug' => 'heart', 'pathway_slug' => 'airway'])
        ->assertNotFound();

    $this->postJson(route('api.v1.show-me'), ['organ_slug' => 'heart', 'structure_id' => (int) ShowMeContent::structureId('lungs', 'trachea')])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('structure_id');

    $this->postJson(route('api.v1.show-me'), ['organ_slug' => 'heart'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['pathway_slug', 'query', 'structure_id']);

    $this->postJson(route('api.v1.show-me'), ['organ_slug' => 'no-such-organ', 'pathway_slug' => 'systemic-circulation'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('organ_slug');

    $this->postJson(route('api.v1.show-me'), ['organ_slug' => 'heart', 'query' => str_repeat('a', 501)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('query');
});

it('resolves a script from free text or a structure, in the request locale', function (): void {
    app()->instance(AIProviderInterface::class, RecordingProvider::forbidden());
    $this->actingAs($this->user);

    $this->postJson(route('api.v1.show-me'), ['organ_slug' => 'heart', 'query' => 'Show me how oxygenated blood travels'])
        ->assertOk()
        ->assertJsonPath('data.pathwaySlug', 'systemic-circulation')
        ->assertJsonPath('data.title', 'Systemic circulation');

    $this->user->forceFill(['locale' => 'bn'])->save();

    $this->postJson(route('api.v1.show-me'), [
        'organ_slug' => 'heart',
        'structure_id' => (int) ShowMeContent::structureId('heart', 'right-ventricle'),
    ])
        ->assertOk()
        ->assertJsonPath('data.pathwaySlug', 'pulmonary-circulation')
        ->assertJsonPath('data.title', 'ফুসফুসীয় সংবহন');
});

it('offers a demonstration for show-me text and nothing for an ordinary question', function (): void {
    app()->instance(AIProviderInterface::class, RecordingProvider::forbidden());
    $this->actingAs($this->user);

    $this->postJson(route('api.v1.show-me.match'), ['organ_slug' => 'heart', 'query' => 'Show me how oxygenated blood travels'])
        ->assertOk()
        ->assertExactJson(['data' => ['offer' => [
            'kind' => 'demonstration',
            'title' => 'Systemic circulation',
            'pathwaySlug' => 'systemic-circulation',
            'matchedBy' => 'alias',
        ]]]);

    $this->postJson(route('api.v1.show-me.match'), ['organ_slug' => 'heart', 'query' => 'What is the aorta?'])
        ->assertOk()
        ->assertExactJson(['data' => ['offer' => null]]);

    $this->postJson(route('api.v1.show-me.match'), ['organ_slug' => 'heart'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('query');
});

it('lists the heart\'s demonstrable pathways, never the airway', function (): void {
    $this->actingAs($this->user);

    $response = $this->getJson(route('api.v1.show-me.options', ['organ' => 'heart']))->assertOk();
    $slugs = collect($response->json('data'))->pluck('pathwaySlug')->all();

    expect($slugs)->toEqualCanonicalizing(['pulmonary-circulation', 'systemic-circulation', 'oxygen-pathway'])
        ->and($response->json('data'))->toContain(['pathwaySlug' => 'systemic-circulation', 'title' => 'Systemic circulation', 'onStageSteps' => 5]);

    $through = $this->getJson(route('api.v1.show-me.options', [
        'organ' => 'heart',
        'structure' => ShowMeContent::structureId('heart', 'right-ventricle'),
    ]))->assertOk();

    expect(collect($through->json('data'))->pluck('pathwaySlug')->all())->toBe(['pulmonary-circulation']);

    $this->getJson(route('api.v1.show-me.options', ['organ' => 'heart', 'structure' => ShowMeContent::structureId('lungs', 'trachea')]))
        ->assertUnprocessable();
});

it('records one demonstration_completed for a published pathway', function (): void {
    $this->actingAs($this->user);
    $pathway = AnatomyPathway::query()->where('slug', 'systemic-circulation')->sole();

    $this->postJson(route('api.v1.show-me.complete'), ['pathway_slug' => 'systemic-circulation', 'steps_seen' => 12])
        ->assertNoContent();

    $event = LearningEvent::query()->where('event_type', LearningEventType::DemonstrationCompleted)->sole();

    expect($event->user_id)->toBe($this->user->id)
        ->and($event->context_type)->toBe('pathway')
        ->and($event->context_id)->toBe($pathway->id)
        ->and($event->payload)->toBe(['steps_seen' => 12]);

    $this->postJson(route('api.v1.show-me.complete'), ['pathway_slug' => 'no-such-pathway', 'steps_seen' => 3])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('pathway_slug');

    $this->postJson(route('api.v1.show-me.complete'), ['pathway_slug' => 'systemic-circulation', 'steps_seen' => 41])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('steps_seen');

    expect(LearningEvent::query()->where('event_type', LearningEventType::DemonstrationCompleted)->count())->toBe(1)
        ->and(LearningEventType::DemonstrationCompleted->isClientReportable())->toBeFalse()
        ->and(trans('progress.activity.one.demonstration_completed', [], 'en'))->not->toBe('progress.activity.one.demonstration_completed')
        ->and(trans('progress.activity.one.demonstration_completed', [], 'bn'))->not->toBe('progress.activity.one.demonstration_completed');
});
