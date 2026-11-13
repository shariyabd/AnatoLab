<?php

declare(strict_types=1);

namespace App\Http\Resources\Flashcards;

use App\Http\Resources\Anatomy\OrganResource;
use App\Http\Resources\Concerns\TranslatesContent;
use App\Services\Progress\DueFlashcard;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One card in the review queue (contract C4).
 *
 * Mirrors `DueFlashcardDto` in resources/js/types/flashcards.ts. The structure
 * block is the card's back; `organ` is the frozen OrganDto so the review page
 * hands it straight to the viewer. `intervals` is additive to C4: the
 * scheduler's own preview, in seconds, for each grade button.
 *
 * Nothing here is an answer key (invariant 4): a flashcard is self-graded
 * recall, and a structure's name is already in every OrganDto.
 *
 * @property-read DueFlashcard $resource
 */
final class DueFlashcardResource extends JsonResource
{
    use TranslatesContent;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        $card = $this->resource->card;
        $structure = $card->structure;

        return [
            'id' => (string) $card->getKey(),
            'dueAt' => $card->due_at->toIso8601String(),
            'isNew' => $card->last_reviewed_at === null,
            'repetitions' => $card->repetitions,
            'lapses' => $card->lapses,
            'structure' => [
                'id' => (string) $structure->getKey(),
                'name' => $structure->translated('name'),
                'taTerm' => $structure->ta_term,
                'description' => $structure->translated('description'),
                'function' => $structure->translated('function'),
            ],
            'organ' => (new OrganResource($this->resource->organ))->resolve($request),
            'intervals' => $this->resource->intervals,
        ];
    }
}
