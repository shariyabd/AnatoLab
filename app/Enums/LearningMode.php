<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How the product presents itself to a learner (handover 24).
 *
 * Changes presentation and language only — never the curriculum, correctness
 * or grading. Explorer: younger learners; Student: the default product;
 * Advanced: university / pre-med, TA terminology and deeper notes.
 */
enum LearningMode: string
{
    case Explorer = 'explorer';
    case Student = 'student';
    case Advanced = 'advanced';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
