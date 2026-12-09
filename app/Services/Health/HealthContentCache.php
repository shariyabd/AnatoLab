<?php

declare(strict_types=1);

namespace App\Services\Health;

use Illuminate\Contracts\Cache\Repository;

/**
 * A generation counter for cached health content.
 *
 * Every cache key embeds the current generation; bumping it orphans every
 * cached hub at once, whatever organ, audience or locale it was for. That is
 * cheaper and safer than tracking which keys a statement edit touches.
 */
final class HealthContentCache
{
    private const GENERATION_KEY = 'health:content:generation';

    public function __construct(private readonly Repository $cache) {}

    public function key(string ...$parts): string
    {
        return 'health:content:'.$this->generation().':'.implode(':', $parts);
    }

    public function bust(): void
    {
        $this->cache->forever(self::GENERATION_KEY, $this->generation() + 1);
    }

    private function generation(): int
    {
        $value = $this->cache->get(self::GENERATION_KEY, 0);

        return is_int($value) ? $value : 0;
    }
}
