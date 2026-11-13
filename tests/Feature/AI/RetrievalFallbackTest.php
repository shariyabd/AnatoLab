<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Contracts\VectorStoreInterface;
use App\Enums\EducationLevel;
use App\Enums\KnowledgeDocumentStatus;
use App\Models\AnatomicalStructure;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use App\Models\Organ;
use App\Models\User;
use App\Services\Rag\EmbeddingService;
use Tests\Support\RecordingProvider;

/*
| Retrieval fallback — handover 18, W2-AI-BE item 3.
|
| The seeded corpus is tagged per organ (structure_id null) at one education
| level. Strict retrieval (organ + structure + level) misses it; the tutor now
| relaxes to organ-level passages, then drops the level, and finally falls back
| to a keyword match over the indexed corpus. The organ filter never relaxes.
*/

beforeEach(function (): void {
    $this->student = User::factory()->create(['education_level' => EducationLevel::Advanced]);
    $this->actingAs($this->student);

    $this->heart = Organ::factory()->published()->create(['slug' => 'heart', 'name' => 'Heart']);
    $this->lungs = Organ::factory()->published()->create(['slug' => 'lungs', 'name' => 'Lungs']);
    $this->ventricle = AnatomicalStructure::factory()->published()->for($this->heart)->create([
        'name' => 'Left Ventricle',
    ]);
});

function fallbackIndexPassage(string $id, string $content, array $metadata): void
{
    app(VectorStoreInterface::class)->upsert([[
        'id' => $id,
        'vector' => app(EmbeddingService::class)->embed($content),
        'content' => $content,
        'metadata' => ['source_title' => 'Heart guide', ...$metadata],
    ]]);
}

it('falls back to organ-level passages at another level when the strict search is empty', function (): void {
    config()->set('ai.retrieval.min_score', -1.0);
    app()->instance(AIProviderInterface::class, RecordingProvider::answering('Grounded.'));

    fallbackIndexPassage('1:0', 'The left ventricle wall is the thickest in the heart.', [
        'organ_id' => $this->heart->id,
        'structure_id' => null,
        'education_level' => 'high_school',
    ]);

    $response = $this->postJson('/api/v1/ai/tutor/ask', [
        'question' => 'Why is its wall thicker?',
        'structureId' => $this->ventricle->getKey(),
    ])->assertOk();

    expect($response->json('data.sources'))->toHaveCount(1)
        ->and($response->json('data.sources.0.excerpt'))->toContain('thickest in the heart')
        ->and($response->json('data.sourceNote'))->toBeNull();
});

it('prefers the strict match when there is one', function (): void {
    config()->set('ai.retrieval.min_score', -1.0);
    app()->instance(AIProviderInterface::class, RecordingProvider::answering('Grounded.'));

    fallbackIndexPassage('1:0', 'Organ-level passage about the heart.', [
        'organ_id' => $this->heart->id,
        'structure_id' => null,
        'education_level' => 'advanced',
    ]);
    fallbackIndexPassage('1:1', 'Structure-level passage about the left ventricle.', [
        'organ_id' => $this->heart->id,
        'structure_id' => $this->ventricle->id,
        'education_level' => 'advanced',
    ]);

    $sources = $this->postJson('/api/v1/ai/tutor/ask', [
        'question' => 'Why is its wall thicker?',
        'structureId' => $this->ventricle->getKey(),
    ])->assertOk()->json('data.sources');

    expect(array_column($sources, 'id'))->toBe(['1:1']);
});

it('never relaxes across organs', function (): void {
    config()->set('ai.retrieval.min_score', -1.0);
    app()->instance(AIProviderInterface::class, RecordingProvider::answering('Grounded.'));

    fallbackIndexPassage('1:0', 'Alveoli exchange gas.', [
        'organ_id' => $this->lungs->id,
        'structure_id' => null,
        'education_level' => 'advanced',
    ]);

    $this->postJson('/api/v1/ai/tutor/ask', [
        'question' => 'Why is its wall thicker?',
        'structureId' => $this->ventricle->getKey(),
    ])->assertOk()->assertJsonPath('data.sources', []);
});

it('falls back to a keyword match over the indexed corpus when vectors find nothing', function (): void {
    $provider = RecordingProvider::answering('Grounded.');
    app()->instance(AIProviderInterface::class, $provider);

    $guide = KnowledgeDocument::factory()->create([
        'title' => 'Heart: organ reference guide',
        'status' => KnowledgeDocumentStatus::Indexed,
    ]);

    KnowledgeChunk::factory()->for($guide, 'document')->about($this->heart->id)->create([
        'content' => '# Heart ## Structures ### Left Ventricle The left ventricle is the most powerful chamber. '
            .'Its wall is about three times thicker than the right ventricle\'s because it must generate much higher pressure.',
    ]);

    $lungGuide = KnowledgeDocument::factory()->create(['status' => KnowledgeDocumentStatus::Indexed]);
    KnowledgeChunk::factory()->for($lungGuide, 'document')->about($this->lungs->id)->create([
        'content' => 'The left lung wall is thicker in places and the left ventricle sits beside it.',
    ]);

    $response = $this->postJson('/api/v1/ai/tutor/ask', [
        'question' => 'Why is its wall thicker?',
        'structureId' => $this->ventricle->getKey(),
    ])->assertOk();

    expect($response->json('data.sources'))->toHaveCount(1)
        ->and($response->json('data.sources.0.title'))->toBe('Heart: organ reference guide')
        ->and($response->json('data.sources.0.excerpt'))->toContain('three times thicker')
        // The cited passage is what the model was grounded in.
        ->and($provider->prompt())->toContain('three times thicker');
});

it('does not keyword-match a document that is not indexed', function (): void {
    $pending = KnowledgeDocument::factory()->create(['status' => KnowledgeDocumentStatus::Pending]);
    KnowledgeChunk::factory()->for($pending, 'document')->about($this->heart->id)->create([
        'content' => 'The left ventricle wall is thicker than any other.',
    ]);

    $this->postJson('/api/v1/ai/tutor/ask', [
        'question' => 'Why is its wall thicker?',
        'structureId' => $this->ventricle->getKey(),
    ])->assertOk()->assertJsonPath('data.sources', []);
});
