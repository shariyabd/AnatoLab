<?php

declare(strict_types=1);

namespace App\Http\Resources\Explore;

use App\Http\Resources\Anatomy\OrganResource;
use App\Http\Resources\Anatomy\OrganSummaryResource;
use App\Http\Resources\Concerns\TranslatesContent;
use App\Models\Organ;
use App\Support\I18n\LocalizedJson;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One card in the Explore organ library.
 *
 * `OrganSummaryResource` plus the one thing a picker needs that a picker does
 * not display: `modelUrl`. Hovering a card calls the viewer's `prefetchOrgan`,
 * and a prefetch cannot warm a URL the client does not have. Fetching the full
 * `OrganResource` per card to obtain it would ship every structure of every
 * organ to draw three thumbnails, which is the exact cost
 * `OrganSummaryResource` exists to avoid.
 *
 * Composed rather than copied: Handover 03 owns both anatomy Resources and
 * this lane does not edit them (`docs/handovers/05-explore-experience.md`,
 * ownership boundaries). The summary's keys stay defined in exactly one place,
 * and `resolveModelUrl` is reused rather than reimplemented so a move from the
 * local disk to a bucket remains a config change.
 *
 * `editorial` (handover 18, C1) rides on the card rather than on the `organ`
 * prop. `organ` is an `OrganDto` handed straight to the viewer, and that shape
 * is frozen (resources/js/anatomy/types.ts); the page already resolves the
 * selected organ's card by slug for its thumbnail and body system, so the
 * information panel finds its copy the same way. It is a few hundred bytes per
 * organ and the library is sent once, not on every organ switch.
 *
 * @mixin Organ
 */
final class ExploreOrganResource extends JsonResource
{
    use TranslatesContent;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        return [
            ...(new OrganSummaryResource($this->resource))->toArray($request),
            'modelUrl' => OrganResource::resolveModelUrl($this->model_path),
            'editorial' => $this->editorial(),
            // Whether the Body Atlas can place this organ, so the panel only
            // offers "Open in Body Atlas" where the atlas will show it. Skin is
            // the atlas's body shell and has no placement of its own.
            'inAtlas' => $this->atlas_placement !== null,
        ];
    }

    /**
     * Mirrors `OrganEditorial` in resources/js/types/explore.ts, or null when
     * the organ has no copy at all — so the panel's sections are skipped by one
     * check rather than four.
     *
     * Facts are re-shaped rather than passed through: `key_facts` is JSON an
     * admin may one day edit, and a row missing a key must not reach a
     * component typed to expect all three.
     *
     * @return array{tagline: string|null, keyFacts: list<array{icon: string, label: string, value: string}>, medicalImportance: string|null, didYouKnow: string|null}|null
     */
    private function editorial(): ?array
    {
        $keyFacts = [];

        $facts = LocalizedJson::field($this->resource, 'key_facts', self::locale());

        foreach (is_array($facts) ? $facts : [] as $fact) {
            if (! is_array($fact) || ! isset($fact['label'], $fact['value'])) {
                continue;
            }

            $keyFacts[] = [
                'icon' => (string) ($fact['icon'] ?? 'info'),
                'label' => (string) $fact['label'],
                'value' => (string) $fact['value'],
            ];
        }

        $tagline = self::nonBlank(self::text($this->translated('tagline')));
        $medicalImportance = self::nonBlank(self::text($this->translated('medical_importance')));
        $didYouKnow = self::nonBlank(self::text($this->translated('did_you_know')));

        if ($tagline === null && $keyFacts === [] && $medicalImportance === null && $didYouKnow === null) {
            return null;
        }

        return [
            'tagline' => $tagline,
            'keyFacts' => $keyFacts,
            'medicalImportance' => $medicalImportance,
            'didYouKnow' => $didYouKnow,
        ];
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    private static function nonBlank(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : $value;
    }
}
