<?php

declare(strict_types=1);

namespace App\Services\Demo\Offers;

use App\Services\Anatomy\AnatomyGraphService;
use App\Services\Anatomy\Graph\PathwaySummary;
use App\Services\Demo\AiPathwayPicker;
use App\Services\Demo\DemonstrationScriptBuilder;
use App\Services\Demo\PathwayMatcher;
use App\Services\Demo\ShowMeQuery;
use App\Services\Demo\ShowMeRequestDetector;

/**
 * Offers a pathway demonstration for a show-me request (handover 30).
 *
 * Only for text the detector recognises as a show-me request, and only on an
 * organ. Deterministic matching first; the model is asked only when that
 * finds nothing, and only to pick a slug from this organ's demonstrable
 * pathways.
 */
final class PathwayOfferSource implements ShowMeOfferSource
{
    public const PRIORITY = 100;

    public function __construct(
        private readonly ShowMeRequestDetector $detector,
        private readonly PathwayMatcher $matcher,
        private readonly AiPathwayPicker $picker,
        private readonly AnatomyGraphService $graph,
    ) {}

    public function priority(): int
    {
        return self::PRIORITY;
    }

    public function offer(ShowMeQuery $query): ?ShowMeOffer
    {
        $organ = $query->organ;

        if ($organ === null || ! $this->detector->isShowMe($query->text)) {
            return null;
        }

        $match = $this->matcher->match($query->text, $query->locale, $organ);

        if ($match !== null) {
            return self::offerFor($match->name, $match->pathwaySlug, $match->matchedBy);
        }

        $candidates = $this->graph->pathwaysFor($organ, $query->locale)
            ->filter(function (PathwaySummary $summary) use ($organ, $query): bool {
                $data = $this->graph->pathway($summary->slug, $query->locale);

                return $data !== null && DemonstrationScriptBuilder::isDemonstrable($data, $organ);
            })
            ->values()
            ->all();

        $slug = $this->picker->pick($query->text, $query->locale, $candidates);

        foreach ($candidates as $candidate) {
            if ($candidate->slug === $slug) {
                return self::offerFor($candidate->name, $candidate->slug, 'ai');
            }
        }

        return null;
    }

    private static function offerFor(string $title, string $slug, string $matchedBy): ShowMeOffer
    {
        return new ShowMeOffer(
            kind: ShowMeOffer::KIND_DEMONSTRATION,
            title: $title,
            pathwaySlug: $slug,
            href: null,
            matchedBy: $matchedBy,
        );
    }
}
