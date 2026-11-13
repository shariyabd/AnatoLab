<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

/**
 * One agent as the student sees it listed (handover 18 C3, GET /api/v1/ai/agents).
 */
final readonly class AgentDescriptor
{
    public function __construct(
        public string $key,
        public string $name,
        public string $role,
        public string $description,
    ) {}
}
