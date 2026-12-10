<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Demo\Offers\ShowMeOfferRegistry;
use App\Services\Tours\TourOfferSource;
use Illuminate\Support\ServiceProvider;

/**
 * Handover 31: guided anatomy tours.
 *
 * Tags the tour offer source into handover 30's `demo.offer-sources`, so the
 * tutor offers a tour before a pathway demonstration. Binds nothing else.
 */
final class TourServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([TourOfferSource::class], ShowMeOfferRegistry::TAG);
    }
}
