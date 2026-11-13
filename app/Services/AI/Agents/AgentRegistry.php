<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

use App\Services\AI\Phrasebook;

/**
 * The four task-specialised agents (handover 18 §2.5).
 *
 * A registry of descriptions, not of behaviour: each agent is its own service
 * with its own typed entry point, because "generate questions", "plan study"
 * and "debrief an exam" take different inputs and return different shapes. A
 * shared `run(array $input)` would erase exactly the typing that keeps an
 * answer key out of the client.
 */
final class AgentRegistry
{
    public const TUTOR = 'tutor';

    public const QUIZMASTER = 'quizmaster';

    public const STUDY_COACH = 'study-coach';

    public const EXAMINER = 'examiner';

    /**
     * The four agents, described in the student's language.
     *
     * @return list<AgentDescriptor>
     */
    public function all(string $locale = 'en'): array
    {
        return array_map(
            static fn (string $key): AgentDescriptor => new AgentDescriptor(
                key: $key,
                name: Phrasebook::text("agent.{$key}.name", $locale),
                role: Phrasebook::text("agent.{$key}.role", $locale),
                description: Phrasebook::text("agent.{$key}.description", $locale),
            ),
            [self::TUTOR, self::QUIZMASTER, self::STUDY_COACH, self::EXAMINER],
        );
    }

    public function find(string $key, string $locale = 'en'): ?AgentDescriptor
    {
        foreach ($this->all($locale) as $agent) {
            if ($agent->key === $key) {
                return $agent;
            }
        }

        return null;
    }
}
