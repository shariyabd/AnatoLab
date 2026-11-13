<?php

declare(strict_types=1);

namespace App\Services\Anatomy;

use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Database\Eloquent\Collection;

/**
 * An organ's story and its conditions, in one locale (handover 19, C4).
 *
 * Takes the locale as an argument and never looks it up (invariant 1). Both
 * reads load that locale's translations in the same single query, so the
 * Explore page and `GET /api/v1/organs/{slug}/story` pay two row queries and
 * one translation query whatever the organ.
 *
 * Only a published organ has a story to tell a student: a draft organ's
 * content may be half-written, and its existence is not something a URL guess
 * should confirm (the same rule AnatomyService applies).
 */
final class BodyStoryService
{
    public function __construct(private readonly AnatomyService $anatomy) {}

    /**
     * The story and conditions for a published organ slug, or null.
     */
    public function forPublishedSlug(string $slug, string $locale): ?BodyStory
    {
        $organ = $this->anatomy->findPublishedOrganBySlug($slug, $locale);

        return $organ === null ? null : $this->forOrgan($organ, $locale);
    }

    public function forOrgan(Organ $organ, string $locale): BodyStory
    {
        $story = OrganStory::query()->where('organ_id', $organ->getKey())->first();

        /** @var Collection<int, OrganCondition> $conditions */
        $conditions = OrganCondition::query()
            ->where('organ_id', $organ->getKey())
            ->published()
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        TranslationPreloader::load($locale, $story, $conditions);

        return new BodyStory($organ, $story, $conditions);
    }
}
