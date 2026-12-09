<?php

declare(strict_types=1);

namespace App\Services\Anatomy\Graph;

use App\Support\I18n\Locale;
use Closure;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

/**
 * Per-locale cache for graph and pathway reads (handover 20).
 *
 * Invalidation is a generation counter rather than `Cache::tags()`: the
 * `database` store this project runs in development does not support tags
 * (see AnatomyService::forgetOrgan), and every key here is derived from data
 * a flush must drop wholesale. Bumping the generation orphans every key at
 * once; the orphans expire with the TTL.
 */
final class GraphCache
{
    /**
     * One hour. Shorter than the anatomy cache because structure and relation
     * edits are observed by observers this lane does not own, so the TTL is
     * the backstop for them; pathway writes flush immediately.
     */
    private const TTL_SECONDS = 3_600;

    private const GENERATION_KEY = 'anatomy:graph:generation';

    public function __construct(private readonly CacheRepository $cache) {}

    /**
     * A cached value, or `$build()`'s result. A null result is not cached, so
     * a 404 does not outlive the publish that would fix it.
     *
     * @template T
     *
     * @param  Closure(): T  $build
     * @return T
     */
    public function remember(string $key, string $locale, Closure $build): mixed
    {
        $fullKey = $this->key($key, $locale);
        $cached = $this->cache->get($fullKey);

        if ($cached !== null) {
            return $cached;
        }

        $value = $build();

        if ($value !== null) {
            $this->cache->put($fullKey, $value, self::TTL_SECONDS);
        }

        return $value;
    }

    public function flush(): void
    {
        $this->cache->forever(self::GENERATION_KEY, $this->generation() + 1);
    }

    private function key(string $key, string $locale): string
    {
        $resolved = Locale::fromLoose($locale) ?? Locale::default();

        return 'anatomy:graph:'.$this->generation().':'.$resolved->value.':'.$key;
    }

    private function generation(): int
    {
        $generation = $this->cache->get(self::GENERATION_KEY, 0);

        return is_numeric($generation) ? (int) $generation : 0;
    }
}
