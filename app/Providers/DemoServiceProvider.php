<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Demo\Offers\PathwayOfferSource;
use App\Services\Demo\Offers\ShowMeOfferRegistry;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Handover 30: "Show me" demonstrations.
 *
 * Tags the pathway offer source and builds the offer registry from the
 * `demo.offer-sources` tag lazily, so a later provider (handover 31's tours)
 * can tag its own source in any order. Registers the `show-me` rate limiter
 * (30 requests a minute per user).
 */
final class DemoServiceProvider extends ServiceProvider
{
    public const RATE_LIMIT_PER_MINUTE = 30;

    public function register(): void
    {
        $this->app->tag([PathwayOfferSource::class], ShowMeOfferRegistry::TAG);

        $this->app->bind(
            ShowMeOfferRegistry::class,
            fn (): ShowMeOfferRegistry => new ShowMeOfferRegistry($this->app->tagged(ShowMeOfferRegistry::TAG)),
        );
    }

    public function boot(): void
    {
        RateLimiter::for('show-me', static fn (Request $request): Limit => Limit::perMinute(self::RATE_LIMIT_PER_MINUTE)
            ->by('show-me:'.($request->user()?->getAuthIdentifier() ?? $request->ip() ?? 'unknown')));
    }
}
