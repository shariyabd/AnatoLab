<?php

declare(strict_types=1);

namespace App\Services\Explore;

use App\Models\Lesson;
use App\Services\Assessment\MissionDefinition;
use Illuminate\Support\Collection;

/**
 * Where a student can go next from one organ on the Explore page.
 *
 * Plain state for `ExplorePathwaysResource`: the lesson the "Start lesson" call
 * to action opens, how many lessons the organ has in total, and the missions
 * that can actually be run on it. No answer key travels here — a mission is
 * carried as its definition only so the resource can read its title and step
 * count; `configuration` never reaches the client (invariant 4).
 */
final readonly class OrganPathways
{
    /**
     * @param  Collection<int, MissionDefinition>  $missions
     */
    public function __construct(
        public ?Lesson $firstLesson,
        public int $lessonCount,
        public Collection $missions,
    ) {}
}
