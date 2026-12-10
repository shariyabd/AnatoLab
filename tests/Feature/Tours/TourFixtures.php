<?php

declare(strict_types=1);

namespace Tests\Feature\Tours;

use App\Enums\HealthTopicType;
use App\Models\HealthStatement;
use App\Models\HealthTopic;
use App\Models\Organ;

/**
 * Test-only health fixtures for handover 31. Never seed data: an approved
 * statement exists here only to prove the stop appears once a human approves
 * one.
 */
final class TourFixtures
{
    public static function statement(Organ $organ, HealthTopicType $topic, bool $approved, string $body): HealthStatement
    {
        $topicRow = HealthTopic::query()->forSubject($organ)->where('topic', $topic->value)->first()
            ?? HealthTopic::factory()->about($organ)->topic($topic)->create();

        $factory = HealthStatement::factory()->for($topicRow, 'topic');

        return ($approved ? $factory->approved() : $factory)->create(['body' => $body]);
    }
}
