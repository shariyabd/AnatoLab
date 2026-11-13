<?php

declare(strict_types=1);

namespace App\Http\Resources\AI;

use App\Services\AI\Agents\AgentDescriptor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One entry of GET /api/v1/ai/agents (handover 18 C3).
 *
 * @property-read AgentDescriptor $resource
 */
final class AgentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->resource->key,
            'name' => $this->resource->name,
            'role' => $this->resource->role,
            'description' => $this->resource->description,
        ];
    }
}
