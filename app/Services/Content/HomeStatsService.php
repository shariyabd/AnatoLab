<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\OrganStatus;
use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Models\Question;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Database\Eloquent\Builder;

/**
 * Real counts for the landing page (handover 18, W2-PAGES-A).
 *
 * Every count is scoped to what a student can reach: a published structure,
 * question or lesson only counts when its organ is published too, because the
 * library hides everything on a draft organ.
 *
 * Cached briefly. The landing page is the most-visited public URL and these
 * are four aggregate queries whose answer changes only when an admin
 * publishes; a few minutes of staleness is invisible on a marketing strip.
 */
final class HomeStatsService
{
    private const CACHE_KEY = 'home:stats:v2';

    private const TTL_SECONDS = 300;

    public function __construct(private readonly CacheRepository $cache) {}

    public function stats(): HomeStats
    {
        $cached = $this->cache->get(self::CACHE_KEY);

        if ($cached instanceof HomeStats) {
            return $cached;
        }

        $publishedOrgan = static fn (Builder $organ): Builder => $organ->where('status', OrganStatus::Published);

        $stats = new HomeStats(
            organs: Organ::query()->published()->count(),
            structures: AnatomicalStructure::query()
                ->published()
                ->whereHas('organ', $publishedOrgan)
                ->count(),
            questions: Question::query()
                ->published()
                ->whereHas('organ', $publishedOrgan)
                ->count(),
            lessons: Lesson::query()
                ->published()
                ->whereHas('organ', $publishedOrgan)
                ->count(),
            systems: BodySystem::query()
                ->whereHas('organs', $publishedOrgan)
                ->count(),
            stories: OrganStory::query()
                ->where('narration', '!=', '')
                ->whereHas('organ', $publishedOrgan)
                ->count(),
            conditions: OrganCondition::query()
                ->published()
                ->whereHas('organ', $publishedOrgan)
                ->count(),
            banglaOrgans: Organ::query()
                ->published()
                ->whereHas('translations', static fn (Builder $translation): Builder => $translation
                    ->where('locale', 'bn')
                    ->where('field', 'name'))
                ->count(),
        );

        $this->cache->put(self::CACHE_KEY, $stats, self::TTL_SECONDS);

        return $stats;
    }
}
