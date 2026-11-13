<?php

declare(strict_types=1);

namespace App\Http\Resources\Living;

use App\Enums\OrganStatus;
use App\Http\Resources\Concerns\TranslatesContent;
use App\Models\Organ;
use App\Services\Anatomy\AtlasSystemPalette;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One organ of the Living Body, in the application locale.
 *
 * The first six keys (`slug`, `name`, `system`, `accentColor`, `sex`, `parts`)
 * are what the viewer's `LivingOrganDto` takes; the rest is drawer copy.
 * `parts` names the nodes of other layers the organ owns — the skull's bones
 * in the skeleton layer — so the twelve organs C1 leaves out of the organs
 * layer can be hovered and selected too. The full
 * story (needs, harms, communication) is fetched when the drawer opens, from
 * `GET /api/v1/organs/{slug}/story`, so the page does not ship forty stories to
 * show one; the narration travels with the page so "Let it speak" can start at
 * once. Mirrored by `LivingOrgan` in resources/js/types/living.ts.
 *
 * Expects `bodySystem` and `story` loaded (LivingBodyService does both).
 *
 * @mixin Organ
 */
final class LivingOrganResource extends JsonResource
{
    use TranslatesContent;

    /**
     * @param  'male'|'female'|null  $sex  the body this organ belongs to; null for every body
     * @param  list<array{layer: string, node: string}>  $parts  other layers' nodes it owns
     */
    public function __construct(
        Organ $organ,
        private readonly ?string $sex = null,
        private readonly array $parts = [],
    ) {
        parent::__construct($organ);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        $published = $this->status === OrganStatus::Published;
        // A draft organ is drawn and clickable, but its story is unreviewed
        // content: none of it — narration included — reaches a student.
        $story = $published ? $this->story : null;
        $narration = $story === null ? '' : trim((string) $story->translated('narration'));

        return [
            'slug' => $this->slug,
            'name' => (string) $this->translated('name'),
            'system' => [
                'slug' => $this->bodySystem->slug,
                'name' => (string) $this->bodySystem->translated('name'),
                'color' => AtlasSystemPalette::colorFor($this->bodySystem->slug),
            ],
            'accentColor' => $this->accent_color,
            'sex' => $this->sex,
            'parts' => $this->parts,
            'tagline' => $this->nullableText($this->translated('tagline')),
            'published' => $published,
            // Only a published organ has a story endpoint and an Explore page to link to.
            'hasStory' => $published && $story !== null,
            'narration' => $narration === '' ? null : $narration,
            'exploreUrl' => $published ? route('explore.show', $this->slug, absolute: false) : null,
        ];
    }

    private function nullableText(mixed $value): ?string
    {
        $text = is_string($value) ? trim($value) : '';

        return $text === '' ? null : $text;
    }
}
