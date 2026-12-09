<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Contracts\AIResponse;
use App\Contracts\LearningContext;
use App\Enums\TutorTask;
use App\Models\User;
use App\Services\AI\Prompt\PromptContext;
use App\Services\AI\Prompt\PromptFragment;
use App\Services\AI\Prompt\PromptFragmentRegistry;
use App\Services\AI\PromptBuilder;

/*
| Handover 21, phase 1 — the prompt-fragment registry. PromptBuilder is closed
| for edits after this handover; new prompt text arrives as a tagged fragment.
*/

function fragmentNamed(string $key, string $text, bool $applies = true): PromptFragment
{
    return new class($key, $text, $applies) implements PromptFragment
    {
        public function __construct(private string $fragmentKey, private string $text, private bool $applies) {}

        public function key(): string
        {
            return $this->fragmentKey;
        }

        public function appliesTo(PromptContext $context): bool
        {
            return $this->applies;
        }

        public function render(PromptContext $context): string
        {
            return $this->text;
        }
    };
}

beforeEach(function (): void {
    $this->context = new LearningContext(
        userId: 1,
        educationLevel: 'high_school',
        difficultyPreference: 'beginner',
        organName: 'Heart',
        structureName: 'Left ventricle',
    );

    $this->turn = new PromptContext(
        user: User::factory()->make(),
        task: TutorTask::Ask,
        locale: 'en',
    );
});

it('leaves the system prompt byte-identical when no fragment is registered', function (string $locale): void {
    $bare = (new PromptBuilder)->systemPrompt($this->context, TutorTask::Ask, $locale);
    $empty = (new PromptBuilder(new PromptFragmentRegistry([])))
        ->systemPrompt($this->context, TutorTask::Ask, $locale, $this->turn);
    $inapplicable = (new PromptBuilder(new PromptFragmentRegistry([fragmentNamed('x', 'Never shown.', false)])))
        ->systemPrompt($this->context, TutorTask::Ask, $locale, $this->turn);

    expect($empty)->toBe($bare)
        ->and($inapplicable)->toBe($bare)
        ->and((new PromptBuilder)->chatOptions($this->context, TutorTask::Ask, $locale)['system'])->toBe($bare);
})->with(['en', 'bn']);

it('appends tagged fragments to the system prompt, ordered by key', function (): void {
    app()->instance('test.fragment.zeta', fragmentNamed('zeta', 'ZETA FRAGMENT'));
    app()->instance('test.fragment.alpha', fragmentNamed('alpha', 'ALPHA FRAGMENT'));
    app()->instance('test.fragment.off', fragmentNamed('mid', 'OFF FRAGMENT', false));
    app()->tag(['test.fragment.zeta', 'test.fragment.alpha', 'test.fragment.off'], PromptFragmentRegistry::TAG);
    app()->forgetInstance(PromptFragmentRegistry::class);
    app()->forgetInstance(PromptBuilder::class);

    $system = app(PromptBuilder::class)->systemPrompt($this->context, TutorTask::Ask, 'en', $this->turn);
    $base = (new PromptBuilder)->systemPrompt($this->context, TutorTask::Ask, 'en');

    expect($system)->toStartWith($base."\n\n")
        ->toContain('ALPHA FRAGMENT')
        ->toContain('ZETA FRAGMENT')
        ->not->toContain('OFF FRAGMENT')
        ->and(strpos($system, 'ALPHA FRAGMENT'))->toBeLessThan(strpos($system, 'ZETA FRAGMENT'));
});

it('sends tagged fragments to the provider with a tutor request', function (): void {
    app()->instance('test.fragment.one', fragmentNamed('aa-test', 'A TAGGED TEST FRAGMENT'));
    app()->tag(['test.fragment.one'], PromptFragmentRegistry::TAG);
    app()->forgetInstance(PromptFragmentRegistry::class);

    $provider = new class implements AIProviderInterface
    {
        /** @var array<string, mixed> */
        public array $options = [];

        public function chat(array $messages, array $options = []): AIResponse
        {
            $this->options = $options;

            return new AIResponse(content: 'An answer.', model: 'fake', promptTokens: 1, completionTokens: 1);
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
    app()->instance(AIProviderInterface::class, $provider);

    $this->actingAs(User::factory()->create())
        ->postJson('/api/v1/ai/tutor/ask', ['question' => 'What does the heart do?'])
        ->assertOk();

    expect($provider->options['system'])->toContain('A TAGGED TEST FRAGMENT');
});
