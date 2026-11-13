<?php

declare(strict_types=1);

namespace App\Services\Anatomy;

use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use Illuminate\Database\Eloquent\Collection;

/**
 * What one organ says about itself, and what can go wrong with it.
 *
 * `story` is null for an organ nobody has written one for yet; `conditions`
 * holds published rows only, in authored order.
 */
final readonly class BodyStory
{
    /**
     * @param  Collection<int, OrganCondition>  $conditions
     */
    public function __construct(
        public Organ $organ,
        public ?OrganStory $story,
        public Collection $conditions,
    ) {}
}
