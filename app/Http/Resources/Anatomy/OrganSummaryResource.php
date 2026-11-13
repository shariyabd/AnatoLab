<?php

declare(strict_types=1);

namespace App\Http\Resources\Anatomy;

use App\Http\Resources\Concerns\TranslatesContent;
use App\Models\Organ;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * The organ picker's payload: enough to draw a card, not enough to load a model.
 *
 * Deliberately NOT OrganDto. types.ts describes what the viewer consumes, and
 * the viewer never consumes a list — it is handed one fully-formed OrganDto by
 * the composable. Emitting OrganDto here would mean shipping 25 structures and
 * a model URL per card to render three thumbnails.
 *
 * @mixin Organ
 */
final class OrganSummaryResource extends JsonResource
{
    use TranslatesContent;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        return [
            'id' => (string) $this->id,
            'slug' => $this->slug,
            'name' => $this->translated('name'),
            'scientificName' => $this->scientific_name,
            'description' => $this->translated('description'),
            'accentColor' => $this->accent_color,
            'thumbnailUrl' => self::resolveThumbnailUrl($this->thumbnail_path),
            'bodySystem' => $this->whenLoaded('bodySystem', fn (): array => [
                'slug' => $this->bodySystem->slug,
                'name' => $this->bodySystem->translated('name'),
            ]),
            'structureCount' => $this->whenCounted('publishedStructures'),
        ];
    }

    /**
     * Null rather than a broken URL: a card without a thumbnail renders its
     * accent colour, and the Vue side can branch on null but not on a 404.
     *
     * Paths under `images/` are the rendered organ portraits
     * (scripts/render-thumbnails.mjs → public/images/organs). They are static
     * site assets rather than model-disk objects, so they resolve through
     * asset(), and only when the file is actually there: a render that has not
     * been produced yet degrades to the accent swatch instead of a 404.
     *
     * Public so every Resource that emits `thumbnailUrl` resolves it here and
     * nowhere else.
     */
    public static function resolveThumbnailUrl(?string $thumbnailPath): ?string
    {
        if ($thumbnailPath === null || $thumbnailPath === '') {
            return null;
        }

        if (str_starts_with($thumbnailPath, 'http://') || str_starts_with($thumbnailPath, 'https://')) {
            return $thumbnailPath;
        }

        if (str_starts_with($thumbnailPath, 'images/')) {
            return is_file(public_path($thumbnailPath)) ? asset($thumbnailPath) : null;
        }

        return Storage::disk((string) config('anatomy.model_disk'))->url($thumbnailPath);
    }
}
