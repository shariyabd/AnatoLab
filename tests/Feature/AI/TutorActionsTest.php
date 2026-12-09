<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Contracts\AIResponse;
use App\Enums\LearningEventType;
use App\Enums\StructureRelationType;
use App\Models\AnatomicalStructure;
use App\Models\ConversationMessage;
use App\Models\LearningEvent;
use App\Models\Organ;
use App\Models\StructureRelation;
use App\Models\User;

/*
| Handover 21, phase 3 — tutor replies carry validated 3D actions.
|
| A model asks for actions in a fenced ```actions block; the student gets a
| clean answer and the server's validated list. With AI_PROVIDER=null
| (phpunit.xml) the offline tutor plans them itself. Hints never carry any.
*/

/**
 * A provider that answers with a fixed reply and records the system prompt.
 */
function actionsProvider(string $reply): AIProviderInterface
{
    return new class($reply) implements AIProviderInterface
    {
        /** @var array<string, mixed> */
        public array $options = [];

        public function __construct(private string $reply) {}

        public function chat(array $messages, array $options = []): AIResponse
        {
            $this->options = $options;

            return new AIResponse(content: $this->reply, model: 'fake', promptTokens: 1, completionTokens: 1);
        }

        public function generateEmbedding(string $text): array
        {
            return [0.0];
        }

        public function generateEmbeddings(array $texts): array
        {
            return array_map(static fn (): array => [0.0], array_values($texts));
        }
    };
}

beforeEach(function (): void {
    $this->student = User::factory()->create();
    $this->actingAs($this->student);

    $this->heart = Organ::factory()->published()->create(['slug' => 'heart', 'name' => 'Heart']);
    $this->lungs = Organ::factory()->published()->create(['slug' => 'lungs', 'name' => 'Lungs']);

    $this->atrium = AnatomicalStructure::factory()->published()->for($this->heart)->create([
        'slug' => 'left-atrium',
        'name' => 'Left Atrium',
        'function' => 'Receives oxygenated blood from the lungs.',
    ]);
    $this->ventricle = AnatomicalStructure::factory()->published()->for($this->heart)->create([
        'slug' => 'left-ventricle',
        'name' => 'Left Ventricle',
        'function' => 'Ejects oxygenated blood into the aorta.',
        'location' => 'Lower left of the heart.',
    ]);
    $this->aorta = AnatomicalStructure::factory()->published()->for($this->heart)->create([
        'slug' => 'aorta',
        'name' => 'Aorta',
        'function' => 'Carries oxygenated blood to the body.',
    ]);
    $this->bronchus = AnatomicalStructure::factory()->published()->for($this->lungs)->create(['slug' => 'bronchus']);

    foreach ([[$this->atrium, $this->ventricle], [$this->ventricle, $this->aorta]] as [$from, $to]) {
        StructureRelation::factory()->create([
            'structure_id' => $from->id,
            'related_structure_id' => $to->id,
            'relation_type' => StructureRelationType::FlowsInto,
        ]);
    }

    $this->v = (string) $this->ventricle->getKey();
});

it('returns a clean answer and validated actions from a model reply', function (): void {
    $block = json_encode([
        ['type' => 'focus', 'structureId' => $this->v],
        ['type' => 'highlight', 'structureIds' => ['aorta'], 'tone' => 'secondary'],
    ]);
    app()->instance(AIProviderInterface::class, actionsProvider(
        "It pumps blood to the whole body.\n\n```actions\n{$block}\n```\nFOLLOW-UP: Why is it thick? || What is the aorta?",
    ));

    $response = $this->postJson('/api/v1/ai/tutor/ask', [
        'question' => 'What does it do?',
        'organSlug' => 'heart',
        'structureId' => $this->ventricle->id,
    ])->assertOk();

    expect($response->json('data.answer'))->toBe('It pumps blood to the whole body.')
        ->and($response->json('data.followUpQuestions'))->toBe(['Why is it thick?', 'What is the aorta?'])
        ->and($response->json('data.actions'))->toBe([
            ['type' => 'focus', 'structureId' => $this->v],
            ['type' => 'highlight', 'structureIds' => [(string) $this->aorta->getKey()], 'tone' => 'secondary'],
        ]);

    // The stored transcript holds the clean answer, never the JSON.
    expect(ConversationMessage::query()->where('role', 'assistant')->value('content'))
        ->not->toContain('```');
});

it('drops and clamps hostile actions from a model reply', function (): void {
    $hostile = [
        ['type' => 'eval', 'code' => 'document.cookie'],
        ['type' => 'focus', 'structureId' => (string) $this->bronchus->getKey()],
        ['type' => 'focus', 'structureId' => '<img src=x onerror=alert(1)>'],
        ['type' => 'rotate', 'yaw' => 9999, 'pitch' => -9999],
        ['type' => 'rotate', 'yaw' => 'NaN', 'pitch' => 0],
        ...array_fill(0, 45, ['type' => 'camera', 'preset' => 'anterior']),
    ];
    app()->instance(AIProviderInterface::class, actionsProvider(
        "Answer.\n```actions\n".json_encode($hostile)."\n```",
    ));

    $actions = $this->postJson('/api/v1/ai/tutor/ask', ['question' => 'Show me', 'organSlug' => 'heart'])
        ->assertOk()
        ->json('data.actions');

    expect($actions)->toBe([
        ['type' => 'rotate', 'yaw' => 180, 'pitch' => -80],
        ['type' => 'camera', 'preset' => 'anterior'],
    ]);
});

it('tells the model the vocabulary and the organ structure ids', function (): void {
    $provider = actionsProvider('Answer.');
    app()->instance(AIProviderInterface::class, $provider);

    $this->postJson('/api/v1/ai/tutor/ask', ['question' => 'Where is it?', 'organSlug' => 'heart'])->assertOk();

    expect($provider->options['system'])
        ->toContain('```actions')
        ->toContain("- {$this->v}: Left Ventricle")
        ->not->toContain('bronchus');
});

it('says nothing about actions to the model for a hint', function (): void {
    $provider = actionsProvider("A hint.\n```actions\n[{\"type\":\"clear\"}]\n```");
    app()->instance(AIProviderInterface::class, $provider);

    $response = $this->postJson('/api/v1/ai/tutor/hint', ['organSlug' => 'heart'])->assertOk();

    expect($provider->options['system'])->not->toContain('```actions')
        ->and($response->json('data.actions'))->toBe([])
        ->and($response->json('data.answer'))->toBe('A hint.');
});

it('focuses and highlights the structure offline (AI_PROVIDER=null)', function (): void {
    $response = $this->postJson('/api/v1/ai/tutor/ask', [
        'question' => 'Where is the left ventricle?',
        'organSlug' => 'heart',
    ])->assertOk();

    expect($response->json('data.source'))->toBe('offline')
        ->and($response->json('data.actions'))->toBe([
            ['type' => 'focus', 'structureId' => $this->v],
            ['type' => 'highlight', 'structureIds' => [$this->v], 'tone' => 'primary'],
        ]);
});

it('focuses the selected structure offline for an explain request', function (): void {
    $actions = $this->postJson('/api/v1/ai/tutor/explain', ['structureId' => $this->ventricle->id])
        ->assertOk()
        ->json('data.actions');

    expect($actions[0])->toBe(['type' => 'focus', 'structureId' => $this->v]);
});

it('traces the flows_into chain offline when the question is about flow', function (): void {
    $actions = $this->postJson('/api/v1/ai/tutor/ask', [
        'question' => 'Where does the blood flow from here?',
        'organSlug' => 'heart',
        'structureId' => $this->ventricle->id,
    ])->assertOk()->json('data.actions');

    expect($actions[2] ?? null)->toBe([
        'type' => 'trace',
        'structureIds' => [(string) $this->atrium->getKey(), $this->v, (string) $this->aorta->getKey()],
    ]);
});

it('carries no actions on a hint, offline either', function (): void {
    $this->postJson('/api/v1/ai/tutor/hint', ['structureId' => $this->ventricle->id])
        ->assertOk()
        ->assertJsonPath('data.actions', []);
});

it('carries no structure actions when nothing is on screen', function (): void {
    $this->postJson('/api/v1/ai/tutor/ask', ['question' => 'Where is the left ventricle?'])
        ->assertOk()
        ->assertJsonPath('data.actions', []);
});

it('records tutor_action_run once per reply that carries actions', function (): void {
    $this->postJson('/api/v1/ai/tutor/ask', [
        'question' => 'Where is the left ventricle?',
        'organSlug' => 'heart',
    ])->assertOk();
    $this->postJson('/api/v1/ai/tutor/hint', ['structureId' => $this->ventricle->id])->assertOk();

    $events = LearningEvent::query()->where('event_type', LearningEventType::TutorActionRun)->get();

    expect($events)->toHaveCount(1)
        ->and($events->first()?->user_id)->toBe($this->student->id);
});
