<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Contracts\VectorStoreInterface;
use App\Infrastructure\VectorStore\MySqlVectorStore;
use App\Models\AnatomicalStructure;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use App\Models\Organ;
use App\Models\User;
use App\Services\AI\Offline\CorpusExcerptFinder;
use App\Services\Rag\EmbeddingService;
use App\Services\Rag\RetrievalService;
use Database\Seeders\AnatomySeeder;
use Database\Seeders\KnowledgeCorpusSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Support\RecordingProvider;

/*
| The bilingual knowledge base (handover 19, lane C8).
|
| Every corpus document carries its locale. Retrieval prefers the reader's
| language and falls back to English; English retrieval never returns a
| Bangla passage; and the offline Bangla tutor now quotes and cites the
| Bangla guides instead of answering uncited.
*/

/**
 * One indexed passage in $locale, with the query text as its content so
 * NullProvider's hash embeddings score it 1.0 against that query.
 */
function localePassage(string $content, ?string $locale, string $title): KnowledgeDocument
{
    $document = KnowledgeDocument::factory()->create(['title' => $title]);
    $document->locale = $locale;
    $document->save();

    app(VectorStoreInterface::class)->upsert([[
        'id' => KnowledgeChunk::vectorIdFor((int) $document->getKey(), 0),
        'vector' => app(EmbeddingService::class)->embed($content),
        'content' => $content,
        'metadata' => ['source_title' => $title, 'document_id' => (int) $document->getKey()],
    ]]);

    return $document;
}

/**
 * The seeded corpus, with the Bangla names the tutor matches questions on.
 * BodyContentSeeder writes these from bn.php in a full seed.
 */
function bilingualCorpus(): void
{
    Storage::fake('local');

    test()->seed(AnatomySeeder::class);
    test()->seed(KnowledgeCorpusSeeder::class);

    Organ::query()->where('slug', 'heart')->sole()->setTranslations('bn', ['name' => 'হৃৎপিণ্ড']);
    Organ::query()->where('slug', 'liver')->sole()->setTranslations('bn', ['name' => 'যকৃৎ']);
    leftVentricle()->setTranslations('bn', ['name' => 'বাম নিলয়']);
}

function leftVentricle(): AnatomicalStructure
{
    return AnatomicalStructure::query()->where('name', 'Left Ventricle')->sole();
}

function tutorIn(string $locale, array $body): Illuminate\Testing\TestResponse
{
    return test()->withHeader('Accept-Language', $locale)
        ->postJson('/api/v1/ai/tutor/ask', $body)
        ->assertOk();
}

describe('vector retrieval', function (): void {
    beforeEach(function (): void {
        app()->singleton(VectorStoreInterface::class, fn (): VectorStoreInterface => new MySqlVectorStore);
    });

    it('prefers passages in the reader\'s language', function (): void {
        localePassage('The left ventricle pumps blood.', 'en', 'English guide');
        localePassage('The left ventricle pumps blood.', 'bn', 'বাংলা সহায়িকা');

        $bangla = app(RetrievalService::class)->search('The left ventricle pumps blood.', locale: 'bn');
        $english = app(RetrievalService::class)->search('The left ventricle pumps blood.', locale: 'en');

        expect(array_map(static fn ($chunk): string => $chunk->sourceTitle, $bangla))->toBe(['বাংলা সহায়িকা'])
            ->and(array_map(static fn ($chunk): string => $chunk->sourceTitle, $english))->toBe(['English guide']);
    });

    it('falls back to English, which is every untagged document, when nothing is in the reader\'s language', function (): void {
        localePassage('The aorta arches over the heart.', null, 'Untagged English guide');

        $chunks = app(RetrievalService::class)->search('The aorta arches over the heart.', locale: 'bn');

        expect($chunks)->toHaveCount(1)
            ->and($chunks[0]->sourceTitle)->toBe('Untagged English guide');
    });

    it('filters nothing when no locale is given, as before', function (): void {
        localePassage('The mitral valve has two cusps.', 'en', 'English guide');
        localePassage('The mitral valve has two cusps.', 'bn', 'বাংলা সহায়িকা');

        expect(app(RetrievalService::class)->search('The mitral valve has two cusps.'))->toHaveCount(2);
    });
});

describe('keyword retrieval over the seeded corpus', function (): void {
    beforeEach(fn () => bilingualCorpus());

    it('answers a Bangla question from the Bangla guide', function (): void {
        $heart = Organ::query()->where('slug', 'heart')->sole();

        $chunks = app(CorpusExcerptFinder::class)->find('বাম নিলয় কী করে?', $heart, leftVentricle(), locale: 'bn');

        expect($chunks)->not->toBeEmpty()
            ->and($chunks[0]->sourceTitle)->toBe('হৃৎপিণ্ড: অঙ্গ-সহায়িকা')
            ->and($chunks[0]->content)->toContain('বাম নিলয়')
            ->and($chunks[0]->content)->toMatch('/।/u')
            ->and($chunks[0]->metadata['locale'])->toBe('bn');
    });

    it('never returns a Bangla passage to an English search', function (): void {
        $chunks = app(CorpusExcerptFinder::class)->find('What does the left ventricle do?', null, null, limit: 5);

        expect($chunks)->not->toBeEmpty();

        foreach ($chunks as $chunk) {
            expect($chunk->content)->not->toMatch('/\p{Bengali}/u')
                ->and($chunk->sourceTitle)->toEndWith('organ reference guide');
        }
    });
});

describe('the offline tutor', function (): void {
    beforeEach(function (): void {
        bilingualCorpus();

        $this->actingAs(User::factory()->create());
    });

    it('cites the Bangla guide under a Bangla answer about a selected part', function (): void {
        $response = tutorIn('bn', ['question' => 'বাম নিলয় কী করে?', 'structureId' => leftVentricle()->id])
            ->assertJsonPath('data.source', 'offline');

        $sources = $response->json('data.sources');

        expect($sources)->not->toBeEmpty()
            ->and($sources[0]['title'])->toBe('হৃৎপিণ্ড: অঙ্গ-সহায়িকা')
            ->and($sources[0]['excerpt'])->toMatch('/\p{Bengali}/u')
            ->and($response->json('data.sourceNote'))->toBeNull();

        foreach ($sources as $source) {
            expect($source['excerpt'])->toMatch('/\p{Bengali}/u');
        }
    });

    it('quotes the Bangla guide in a Bangla answer about an organ named in the question', function (): void {
        $response = tutorIn('bn', ['question' => 'যকৃৎ কোথায় থাকে?'])
            ->assertJsonPath('data.source', 'offline');

        expect($response->json('data.sources.0.title'))->toBe('যকৃৎ: অঙ্গ-সহায়িকা')
            ->and($response->json('data.answer'))->toContain('**কোর্সের রেফারেন্স থেকে:**')
            ->and($response->json('data.answer'))->toContain('মধ্যচ্ছদার ঠিক নিচে');
    });

    it('still cites the English guide in English', function (): void {
        $response = tutorIn('en', ['question' => 'Where is the liver?'])
            ->assertJsonPath('data.source', 'offline');

        expect($response->json('data.sources.0.title'))->toBe('Liver: organ reference guide')
            ->and($response->json('data.answer'))->toContain('**From the course reference:**')
            ->and($response->json('data.answer'))->not->toMatch('/\p{Bengali}/u');
    });

    it('falls back to an uncited Bangla answer when the organ has no Bangla guide', function (): void {
        $heart = Organ::query()->where('slug', 'heart')->sole();
        KnowledgeDocument::query()->where('title', KnowledgeCorpusSeeder::titleFor($heart, 'bn'))->sole()->delete();

        $response = tutorIn('bn', ['question' => 'বাম নিলয় কী করে?', 'structureId' => leftVentricle()->id]);

        // The English guide is found, but a Bangla answer cannot quote it,
        // so it is neither quoted nor cited.
        expect($response->json('data.sources'))->toBe([])
            ->and($response->json('data.sourceNote'))->toMatch('/\p{Bengali}/u')
            ->and($response->json('data.answer'))->not->toContain('From the course reference');
    });

    it('grounds a real provider in Bangla on the Bangla guide', function (): void {
        $provider = RecordingProvider::answering('বাম নিলয় সারা দেহে রক্ত পাম্প করে।');
        app()->instance(AIProviderInterface::class, $provider);

        $response = tutorIn('bn', ['question' => 'বাম নিলয় কী করে?', 'structureId' => leftVentricle()->id])
            ->assertJsonPath('data.source', 'ai');

        $prompt = implode("\n", array_column($provider->seen, 'content'));

        expect($response->json('data.sources.0.title'))->toBe('হৃৎপিণ্ড: অঙ্গ-সহায়িকা')
            ->and($prompt)->toContain('হৃৎপিণ্ড: অঙ্গ-সহায়িকা');
    });
});
