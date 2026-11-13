<?php

declare(strict_types=1);

namespace App\Services\Explore;

use App\Enums\DifficultyPreference;
use App\Models\Lesson;
use App\Models\Organ;
use App\Services\Assessment\MissionDefinition;
use App\Services\Assessment\MissionService;
use App\Services\Lessons\LessonFilters;
use App\Services\Lessons\LessonService;

/**
 * The lessons and missions an organ on the Explore page links to — handover 18.
 *
 * Composed from the two services that already decide what is servable, so the
 * information panel can never offer a lesson or mission that then 404s:
 * `LessonService::listPublished` follows the organ's own published state, and
 * `MissionService::listPublished` drops any mission whose steps do not resolve
 * to a published structure.
 *
 * Query cost is constant in the size of the library: one lesson query filtered
 * by organ, and one eager-loaded mission query (the Explore page test pins it),
 * plus one translation query each for a non-English locale.
 */
final class OrganPathwayService
{
    /** A panel link list, not a catalogue: the missions page holds the rest. */
    public const MISSION_LIMIT = 3;

    public function __construct(
        private readonly LessonService $lessons,
        private readonly MissionService $missions,
    ) {}

    public function for(Organ $organ, string $locale = 'en'): OrganPathways
    {
        $lessons = $this->lessons->listPublished(new LessonFilters(organSlug: $organ->slug), $locale);

        // The easiest lesson first, then by title: "Start lesson" is the
        // on-ramp, and an advanced lesson is a poor first step.
        $firstLesson = $lessons
            ->sortBy([
                fn (Lesson $a, Lesson $b): int => self::rank($a->difficulty) <=> self::rank($b->difficulty),
                fn (Lesson $a, Lesson $b): int => strcmp($a->title, $b->title),
            ])
            ->first();

        $missions = $this->missions->listPublished($locale)
            ->filter(fn (MissionDefinition $definition): bool => $definition->mission->organ_id === $organ->id)
            ->take(self::MISSION_LIMIT)
            ->values();

        return new OrganPathways(
            firstLesson: $firstLesson instanceof Lesson ? $firstLesson : null,
            lessonCount: $lessons->count(),
            missions: $missions,
        );
    }

    private static function rank(DifficultyPreference $difficulty): int
    {
        return match ($difficulty) {
            DifficultyPreference::Beginner => 0,
            DifficultyPreference::Intermediate => 1,
            DifficultyPreference::Advanced => 2,
        };
    }
}
