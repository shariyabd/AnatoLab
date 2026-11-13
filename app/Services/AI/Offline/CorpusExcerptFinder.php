<?php

declare(strict_types=1);

namespace App\Services\AI\Offline;

use App\Contracts\RetrievedChunk;
use App\Enums\KnowledgeDocumentStatus;
use App\Models\AnatomicalStructure;
use App\Models\KnowledgeChunk;
use App\Models\Organ;
use App\Services\AI\BanglaText;
use App\Services\Rag\RetrievalService;
use Illuminate\Database\Eloquent\Builder;

/**
 * Keyword retrieval over the indexed knowledge corpus.
 *
 * The fallback when vector retrieval returns nothing — which, with the default
 * `VECTOR_STORE=null` (an in-memory store that starts every request empty) and
 * NullProvider's hash embeddings, is every time. The corpus is still in
 * `knowledge_chunks`, seeded per organ (KnowledgeCorpusSeeder), so a lexical
 * match against it is real grounding rather than none.
 *
 * Returns RetrievedChunk so the result is cited exactly like a vector hit: the
 * panel shows the passage, and the stored turn records the chunk id. The
 * content is the matching *sentences*, not the whole 2,000-character chunk — a
 * citation should show what was used.
 *
 * Organ-scoped whenever an organ is on screen, so a heart question can never be
 * answered from the lung guide.
 *
 * Language-scoped too (handover 19, C8): a search in a locale reads only the
 * documents written in it, and English is every untagged document. Choosing
 * to fall back from Bangla to English is the caller's decision, not this
 * class's — a Bangla composer cannot quote an English passage.
 */
final class CorpusExcerptFinder
{
    /** Chunks scored per search. The seeded corpus is ~30 chunks per organ set. */
    private const CANDIDATE_LIMIT = 400;

    public function __construct(
        private readonly TextMatcher $text,
        private readonly QuestionIntent $intent,
    ) {}

    /**
     * @param  string  $locale  the language of the documents searched
     * @return list<RetrievedChunk>
     */
    public function find(
        string $question,
        ?Organ $organ = null,
        ?AnatomicalStructure $structure = null,
        int $limit = 2,
        int $sentencesPerExcerpt = 2,
        string $locale = RetrievalService::FALLBACK_LOCALE,
    ): array {
        $english = $locale === RetrievalService::FALLBACK_LOCALE;
        $keywords = $this->text->keywords($question);
        $terms = $this->intent->terms($this->intent->detect($question), $locale);
        // The subject itself — the structure, else the organ — ranks the
        // section written about it above passing mentions, and is the whole
        // search when the student wrote no words of their own. A Bangla
        // document names it in Bangla.
        $phrase = $english
            ? $structure->name ?? $organ?->name
            : $this->localName($structure, $locale) ?? $this->localName($organ, $locale);

        if (($keywords === [] && $phrase === null) || $limit < 1) {
            return [];
        }

        $chunks = KnowledgeChunk::query()
            ->whereHas('document', static function (Builder $query) use ($english, $locale): void {
                $query->where('status', KnowledgeDocumentStatus::Indexed)
                    ->where(static function (Builder $query) use ($english, $locale): void {
                        $query->where('locale', $locale);

                        if ($english) {
                            $query->orWhereNull('locale');
                        }
                    });
            })
            ->when($organ instanceof Organ, static fn (Builder $query) => $query->where('organ_id', $organ?->getKey()))
            ->with('document:id,title')
            ->orderBy('id')
            ->limit(self::CANDIDATE_LIMIT)
            ->get(['id', 'document_id', 'chunk_index', 'content', 'organ_id', 'structure_id', 'education_level']);

        $scored = [];
        $seen = [];

        foreach ($chunks as $chunk) {
            ['sentences' => $sentences, 'scores' => $scores, 'sections' => $sections] = $this->text->scorePassage(
                $chunk->content,
                $keywords,
                $terms,
                $phrase,
            );

            // Overlapping chunks repeat sentences; a passage already cited
            // from the previous chunk is not a second source.
            $picked = array_values(array_filter(
                $this->text->pick($sentences, $scores, $sentencesPerExcerpt, $sections),
                static fn (string $sentence): bool => ! isset($seen[$sentence]),
            ));

            if ($picked === []) {
                continue;
            }

            foreach ($picked as $sentence) {
                $seen[$sentence] = true;
            }

            $bonus = $structure instanceof AnatomicalStructure && $chunk->structure_id === (int) $structure->getKey() ? 2 : 0;

            $scored[] = [
                'chunk' => $chunk,
                'excerpt' => implode(' ', $picked),
                'score' => max($scores) + $bonus,
            ];
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        $maximum = max(1, 2 * count($keywords) + 3 + count($terms) + 2);

        return array_map(
            static fn (array $hit): RetrievedChunk => new RetrievedChunk(
                id: $hit['chunk']->vectorId(),
                content: $hit['excerpt'],
                // A lexical score, normalised into the contract's [0,1].
                score: min(1.0, $hit['score'] / $maximum),
                sourceTitle: $hit['chunk']->document->title,
                metadata: [
                    'organ_id' => $hit['chunk']->organ_id,
                    'structure_id' => $hit['chunk']->structure_id,
                    'education_level' => $hit['chunk']->education_level,
                    'retrieval' => 'keyword',
                    'locale' => $locale,
                ],
            ),
            array_slice($scored, 0, $limit),
        );
    }

    /**
     * The subject's name as a document in $locale writes it, or null when it
     * has no translation — an English name would never match Bangla prose.
     */
    private function localName(Organ|AnatomicalStructure|null $model, string $locale): ?string
    {
        if ($model === null) {
            return null;
        }

        $name = $model->translated('name', $locale);

        if (! is_string($name) || trim($name) === '') {
            return null;
        }

        return $locale !== 'bn' || BanglaText::isBangla($name) ? $name : null;
    }
}
