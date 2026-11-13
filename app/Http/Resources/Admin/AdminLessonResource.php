<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use App\Http\Resources\Concerns\TranslatesContent;
use App\Models\Lesson;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Support\Facades\App;

/**
 * One lesson in the admin listing and editor.
 *
 * Emits `content` whole. A lesson's steps are curriculum, not an answer key —
 * the questions a lesson links to hold the correctness data, and those go
 * through AdminQuestionResource with its policy check.
 *
 * @mixin Lesson
 */
final class AdminLessonResource extends JsonResource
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

        return [
            'id' => (string) $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            // The admin's-language title for listings; `title` is the English the form edits.
            'localizedTitle' => $this->translated('title'),
            'description' => $this->description,
            'objective' => $this->objective,
            'difficulty' => $this->difficulty->value,
            'difficultyLabel' => $this->difficulty->label(),
            'estimatedMinutes' => $this->estimated_minutes,
            'status' => $this->status->value,
            'statusLabel' => $this->status->label(),
            'content' => $this->content,
            'stepCount' => count($this->content['steps'] ?? []),
            'organ' => $this->whenLoaded('organ', fn (): array => [
                'id' => (string) $this->organ->id,
                'slug' => $this->organ->slug,
                'name' => $this->organ->translated('name'),
                'status' => $this->organ->status->value,
            ]),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
