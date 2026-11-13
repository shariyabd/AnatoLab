<?php

declare(strict_types=1);

namespace App\Http\Resources\Body;

use App\Http\Resources\Concerns\TranslatesContent;
use App\Models\OrganCondition;
use App\Support\I18n\LocalizedJson;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One condition, in the application locale (handover 19, contract C4).
 *
 * Mirrors `OrganConditionDto` in resources/js/types/body.ts. `visualPreset`,
 * `intensity` and `targetStructure` go straight to the viewer's
 * `applyCondition()` (contract C5). `illustrative` is always true: every
 * pathology picture is generated from the healthy mesh (decision D4), and the
 * page labels it so in both languages.
 *
 * @mixin OrganCondition
 */
final class OrganConditionResource extends JsonResource
{
    use TranslatesContent;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        $locale = self::locale();

        return [
            'slug' => $this->slug,
            'name' => (string) $this->translated('name'),
            'category' => $this->category->value,
            'visualPreset' => $this->visual_preset->value,
            'intensity' => round(max(0.0, min(1.0, (float) $this->intensity)), 3),
            'targetStructure' => $this->target_structure,
            'summary' => (string) $this->translated('summary'),
            'causes' => self::sentences(LocalizedJson::field($this->resource, 'causes', $locale, allText: true)),
            'signs' => self::sentences(LocalizedJson::field($this->resource, 'signs', $locale, allText: true)),
            'prevention' => self::sentences(LocalizedJson::field($this->resource, 'prevention', $locale, allText: true)),
            'illustrative' => true,
        ];
    }

    /**
     * @return list<string>
     */
    private static function sentences(mixed $rows): array
    {
        $clean = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (is_string($row) && trim($row) !== '') {
                $clean[] = $row;
            }
        }

        return $clean;
    }
}
