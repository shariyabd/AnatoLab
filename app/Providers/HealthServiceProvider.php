<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\HealthSource;
use App\Models\HealthStatement;
use App\Models\HealthTopic;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Models\RedFlag;
use App\Policies\Health\HealthSourcePolicy;
use App\Policies\Health\HealthStatementPolicy;
use App\Policies\Health\RedFlagPolicy;
use App\Services\Anatomy\BodyStoryService;
use App\Services\Health\HealthContentCache;
use App\Services\Health\HealthContentObserver;
use App\Services\Health\HealthContentService;
use App\Support\I18n\TranslationCatalog;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Handover 36. Binds HealthContentService with its configuration, registers
 * the health admin policies, and attaches
 * the cache-busting observer to every model a health hub is built from —
 * including two legacy models owned by handover 19, observed from here rather
 * than edited (final PRD program §2 rule 10).
 */
final class HealthServiceProvider extends ServiceProvider
{
    /**
     * @var list<class-string<\Illuminate\Database\Eloquent\Model>>
     */
    private const OBSERVED = [
        HealthStatement::class,
        HealthTopic::class,
        HealthSource::class,
        RedFlag::class,
        OrganCondition::class,
        OrganStory::class,
    ];

    /**
     * @var array<class-string, class-string>
     */
    private const POLICIES = [
        HealthStatement::class => HealthStatementPolicy::class,
        HealthSource::class => HealthSourcePolicy::class,
        RedFlag::class => RedFlagPolicy::class,
    ];

    public function register(): void
    {
        $this->app->bind(HealthContentService::class, static function (Application $app): HealthContentService {
            $numbers = config('health.emergency_numbers', []);

            return new HealthContentService(
                stories: $app->make(BodyStoryService::class),
                cacheKeys: $app->make(HealthContentCache::class),
                cache: $app->make(Repository::class),
                catalog: $app->make(TranslationCatalog::class),
                // Never in production, whatever the environment variable says.
                showUnreviewed: (bool) config('health.show_unreviewed', false) && ! $app->isProduction(),
                emergencyNumbers: is_array($numbers) ? $numbers : [],
            );
        });
    }

    public function boot(): void
    {
        foreach (self::OBSERVED as $model) {
            $model::observe(HealthContentObserver::class);
        }

        foreach (self::POLICIES as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }
}
