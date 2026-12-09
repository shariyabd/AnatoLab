<?php

declare(strict_types=1);

namespace App\Services\Health;

use Illuminate\Database\Eloquent\Model;

/**
 * Busts the health content cache when anything a hub is built from changes:
 * statements, topics, sources, red flags, and the legacy story/conditions.
 * Registered by HealthServiceProvider (rule 10: our own observer, no edits to
 * another lane's models).
 */
final class HealthContentObserver
{
    public function __construct(private readonly HealthContentCache $cache) {}

    public function saved(Model $model): void
    {
        $this->cache->bust();
    }

    public function deleted(Model $model): void
    {
        $this->cache->bust();
    }
}
