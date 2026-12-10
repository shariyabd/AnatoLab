<?php

declare(strict_types=1);

namespace App\Services\Demo\Offers;

use App\Services\Demo\ShowMeQuery;

/**
 * One way to answer "show me …" (handover 30). Tagged `demo.offer-sources`;
 * sources run in ascending priority() and the first non-null offer wins.
 */
interface ShowMeOfferSource
{
    public function priority(): int;

    public function offer(ShowMeQuery $query): ?ShowMeOffer;
}
