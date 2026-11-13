<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use App\Http\Resources\Concerns\TranslatesContent;
use App\Models\Organ;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Support\Facades\App;

/**
 * One organ in the admin listing.
 *
 * `status` and the draft/published counts are the point — the student-facing
 * OrganSummaryResource never emits them because a student only ever sees
 * published rows and has nothing to compare against.
 *
 * @mixin Organ
 */
final class AdminOrganResource extends JsonResource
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
            'bodySystemId' => (string) $this->body_system_id,
            'slug' => $this->slug,
            'name' => $this->name,
            // What a reader of the admin's language calls it — for listings
            // and titles. `name` stays the English base column the form edits.
            'localizedName' => $this->translated('name'),
            'scientificName' => $this->scientific_name,
            'description' => $this->description,
            'modelPath' => $this->model_path,
            'modelFormat' => $this->model_format->value,
            'thumbnailPath' => $this->thumbnail_path,
            'accentColor' => $this->accent_color,
            'status' => $this->status->value,
            'statusLabel' => $this->status->label(),
            'bodySystem' => $this->whenLoaded('bodySystem', fn (): array => [
                'slug' => $this->bodySystem->slug,
                'name' => $this->bodySystem->translated('name'),
            ]),
            'structureCount' => $this->whenCounted('structures'),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
