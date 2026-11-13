<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use App\Http\Resources\Concerns\TranslatesContent;
use App\Models\Question;
use App\Models\User;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Support\Facades\App;

/**
 * One question as an administrator sees it — answer key included.
 *
 * This is the single sanctioned exception to invariant 4 in the whole
 * codebase. A reviewer cannot approve a question whose correct answer they
 * cannot see (PRD §24), so the key is emitted here and nowhere else.
 *
 * Two things make that safe, and both are required:
 *
 * 1. The route is behind the `admin` middleware.
 * 2. **This Resource asks the policy itself.** Being rendered inside the admin
 *    area is not sufficient — a Resource reached from anywhere else, by a
 *    future route added to the wrong group, still emits nothing. Middleware
 *    guards the area; QuestionPolicy::viewAnswerKey() guards the field
 *    (docs/architecture.md §14, docs/engineering.md §10).
 *
 * When the ability is denied the key is *absent*, not null: an explicitly null
 * `correctOptionId` still tells a reader the field exists and invites a client
 * to depend on it.
 *
 * @mixin Question
 */
final class AdminQuestionResource extends JsonResource
{
    use TranslatesContent {
        collection as private translatedCollection;
    }

    /**
     * The admin listings hand over a paginator, which the preloader cannot see
     * into; load the page's translations in one query before the rows are
     * built, instead of one per row.
     *
     * @param  mixed  $resource
     */
    public static function collection($resource): AnonymousResourceCollection
    {
        if ($resource instanceof AbstractPaginator) {
            TranslationPreloader::load(App::getLocale(), $resource->getCollection());
        }

        return self::translatedCollection($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        $payload = [
            'id' => (string) $this->id,
            'type' => $this->type->value,
            'typeLabel' => $this->type->label(),
            'question' => $this->question,
            // The admin's-language stem for listings and the review queue;
            // `question` is the English the form edits.
            'localizedQuestion' => $this->translated('question'),
            'difficulty' => $this->difficulty,
            'status' => $this->status->value,
            'statusLabel' => $this->status->label(),
            'generatedByAi' => $this->generated_by_ai,
            'generatedFor' => self::generatedFor($this->resource),
            'explanation' => $this->explanation,
            'organ' => $this->whenLoaded('organ', fn (): array => [
                'id' => (string) $this->organ->id,
                'slug' => $this->organ->slug,
                'name' => $this->organ->translated('name'),
            ]),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];

        if (! self::maySeeAnswerKey($request, $this->resource)) {
            return $payload;
        }

        return [
            ...$payload,
            'correctStructureId' => $this->correct_structure_id === null
                ? null
                : (string) $this->correct_structure_id,
            'correctStructureName' => $this->whenLoaded(
                'correctStructure',
                fn (): ?string => $this->correctStructure?->name,
            ),
            'options' => $this->whenLoaded('options', fn (): array => $this->options
                ->map(static fn ($option): array => [
                    'id' => (string) $option->id,
                    'label' => $option->label,
                    'value' => $option->value,
                    'isCorrect' => $option->is_correct,
                ])
                ->all()),
        ];
    }

    /**
     * Who an AI practice question was generated for, when it was.
     *
     * The Quizmaster agent stamps `metadata.generated_for_user_id` on the
     * practice questions it writes for one student (handover 18, C2/C3). The
     * reviewer is shown that student's name so a queue of generated questions
     * reads as "made for whom", not as anonymous rows. Null for anything else,
     * including an id that no longer resolves to a user.
     *
     * @return array{id: string, name: string}|null
     */
    private static function generatedFor(Question $question): ?array
    {
        $id = $question->metadata['generated_for_user_id'] ?? null;

        if (! is_int($id) && ! (is_string($id) && ctype_digit($id))) {
            return null;
        }

        $user = User::query()->find((int) $id);

        return $user === null ? null : ['id' => (string) $user->id, 'name' => $user->name];
    }

    private static function maySeeAnswerKey(Request $request, Question $question): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->can('viewAnswerKey', $question);
    }
}
