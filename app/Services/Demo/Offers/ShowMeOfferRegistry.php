<?php

declare(strict_types=1);

namespace App\Services\Demo\Offers;

use App\Services\Demo\ShowMeQuery;

/**
 * Every way to answer "show me …", in priority order (handover 30).
 *
 * Sources are services tagged TAG. They run in ascending priority() and the
 * first non-null offer wins: handover 31 registers its tour source below
 * PathwayOfferSource's 100, so a matching tour is offered before a pathway.
 */
final class ShowMeOfferRegistry
{
    public const TAG = 'demo.offer-sources';

    /** @var list<ShowMeOfferSource> */
    private readonly array $sources;

    /**
     * @param  iterable<ShowMeOfferSource>  $sources  tagged 'demo.offer-sources'
     */
    public function __construct(iterable $sources = [])
    {
        $sorted = [];

        foreach ($sources as $source) {
            $sorted[] = $source;
        }

        usort($sorted, static fn (ShowMeOfferSource $a, ShowMeOfferSource $b): int => $a->priority() <=> $b->priority());

        $this->sources = $sorted;
    }

    public function offer(ShowMeQuery $query): ?ShowMeOffer
    {
        foreach ($this->sources as $source) {
            $offer = $source->offer($query);

            if ($offer instanceof ShowMeOffer) {
                return $offer;
            }
        }

        return null;
    }
}
