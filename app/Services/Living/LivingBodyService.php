<?php

declare(strict_types=1);

namespace App\Services\Living;

use App\Models\Organ;
use App\Services\Anatomy\AtlasLayerParts;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Database\Eloquent\Collection;

/**
 * The Living Body read (handover 19, contract C6): which organs the living
 * person is made of, in the reader's language, and which body layers exist.
 *
 * Takes the locale as an argument and never looks anything up from the
 * request (invariant 1). The organ list is the intersection of what the body
 * draws and what the database knows: a drawn organ with no row is still drawn
 * (the page names it from its slug), and a row with no node anywhere in the
 * body has nothing to click on here. "What the body draws" is every node of
 * the `organs` layer plus the twelve organs C1 leaves to another layer (the
 * skull in the skeleton, the vascular system in the vessels): the same
 * `AtlasLayerParts` map the Body Atlas uses names their nodes, so the two
 * viewers agree on what a click on a bone means.
 *
 * Draft organs are included on purpose. The living body is one model, not a
 * catalogue of published content; a student can click the spleen before its
 * Explore page is written. `published` tells the page whether to offer the
 * Explore link and the full story.
 */
final class LivingBodyService
{
    public function __construct(private readonly LivingBodyManifest $manifest) {}

    public function scene(string $locale = 'en'): LivingBodyScene
    {
        $sexes = $this->manifest->organSexes();
        $parts = AtlasLayerParts::resolve($this->manifest->layerNodes());
        $slugs = array_values(array_unique([...array_keys($sexes), ...array_keys($parts)]));

        /** @var Collection<int, Organ> $organs */
        $organs = $slugs === []
            ? new Collection
            : Organ::query()
                ->whereIn('slug', $slugs)
                ->with(['bodySystem', 'story'])
                ->orderBy('name')
                ->get();

        // Organ, system and story names in the locale: one translation query.
        TranslationPreloader::load($locale, $organs);

        return new LivingBodyScene(
            organs: $organs,
            sexes: $sexes,
            layers: $this->manifest->layers(),
            manifestUrl: $this->manifest->url(),
            parts: $parts,
        );
    }
}
