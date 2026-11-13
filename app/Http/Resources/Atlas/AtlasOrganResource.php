<?php

declare(strict_types=1);

namespace App\Http\Resources\Atlas;

use App\Enums\OrganStatus;
use App\Http\Resources\Anatomy\OrganResource;
use App\Http\Resources\Anatomy\OrganSummaryResource;
use App\Http\Resources\Concerns\TranslatesContent;
use App\Services\Anatomy\AtlasEntry;
use App\Services\Anatomy\AtlasSystemPalette;
use App\Support\I18n\LocalizedJson;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One organ in the Body Atlas: `AtlasOrganDto` (resources/js/anatomy/atlas/types.ts)
 * plus the copy the selected-organ card shows.
 *
 * `id`, `slug`, `name`, `system`, `accentColor`, `sex` and `source` are exactly
 * the library's DTO; the composable hands the object to the atlas as-is. The
 * rest (`published`, `illustrative`, `tagline`, `thumbnailUrl`,
 * `structureCount`, `keyFacts`) are page data the library ignores.
 * `resources/js/types/atlas.ts` mirrors this shape.
 *
 * Wraps an `AtlasEntry` from `AtlasService::entries()`: `bodySystem` loaded,
 * `published_structures_count` counted, placement already validated.
 *
 * @property AtlasEntry $resource
 */
final class AtlasOrganResource extends JsonResource
{
    use TranslatesContent;

    /** The card shows three facts; the Explore info panel shows them all. */
    private const KEY_FACT_LIMIT = 3;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        $entry = $this->resource;
        $organ = $entry->organ;
        $published = $organ->status === OrganStatus::Published;

        return [
            'id' => (string) $organ->id,
            'slug' => $organ->slug,
            'name' => $organ->translated('name'),
            'system' => [
                'slug' => $organ->bodySystem->slug,
                'name' => $organ->bodySystem->translated('name'),
                'color' => AtlasSystemPalette::colorFor($organ->bodySystem->slug),
            ],
            'accentColor' => $organ->accent_color,
            'sex' => $entry->sex,
            'source' => self::source($entry),
            'published' => $published,
            'illustrative' => $entry->illustrative,
            'tagline' => $organ->translated('tagline'),
            'thumbnailUrl' => OrganSummaryResource::resolveThumbnailUrl($organ->thumbnail_path),
            'structureCount' => (int) $organ->getAttribute('published_structures_count'),
            'keyFacts' => self::keyFacts(LocalizedJson::field($organ, 'key_facts', self::locale())),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function source(AtlasEntry $entry): array
    {
        if ($entry->source['kind'] === 'layer') {
            return ['kind' => 'layer', 'parts' => $entry->source['parts']];
        }

        $placement = $entry->source['placement'];

        return [
            'kind' => 'model',
            'url' => OrganResource::resolveModelUrl($entry->source['modelPath']),
            'placement' => [
                'position' => self::vector($placement['position'] ?? null),
                'size' => (float) (is_numeric($placement['size'] ?? null) ? $placement['size'] : 1.0),
                'rotation' => self::vector($placement['rotation'] ?? null),
                'mirror' => ($placement['mirror'] ?? false) === true,
            ],
        ];
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private static function vector(mixed $value): array
    {
        if (! is_array($value) || count($value) !== 3) {
            return [0.0, 0.0, 0.0];
        }

        $values = array_values($value);

        return [
            is_numeric($values[0]) ? (float) $values[0] : 0.0,
            is_numeric($values[1]) ? (float) $values[1] : 0.0,
            is_numeric($values[2]) ? (float) $values[2] : 0.0,
        ];
    }

    /**
     * Only well-formed `{icon, label, value}` facts, first three.
     *
     * @return list<array{icon: string, label: string, value: string}>
     */
    private static function keyFacts(mixed $facts): array
    {
        $clean = [];

        foreach (is_array($facts) ? $facts : [] as $fact) {
            if (! is_array($fact)) {
                continue;
            }

            $icon = $fact['icon'] ?? null;
            $label = $fact['label'] ?? null;
            $value = $fact['value'] ?? null;

            if (! is_string($icon) || ! is_string($label) || ! is_string($value)) {
                continue;
            }

            $clean[] = ['icon' => $icon, 'label' => $label, 'value' => $value];

            if (count($clean) === self::KEY_FACT_LIMIT) {
                break;
            }
        }

        return $clean;
    }
}
