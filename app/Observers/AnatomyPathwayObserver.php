<?php

declare(strict_types=1);

namespace App\Observers;

use App\Services\Anatomy\Graph\GraphCache;
use Illuminate\Database\Eloquent\Model;

/**
 * Flushes the graph and pathway cache when a pathway or one of its steps is
 * written (handover 20). Attached to both models by attribute.
 */
final class AnatomyPathwayObserver
{
    public function __construct(private readonly GraphCache $cache) {}

    public function saved(Model $model): void
    {
        $this->cache->flush();
    }

    public function deleted(Model $model): void
    {
        $this->cache->flush();
    }
}
