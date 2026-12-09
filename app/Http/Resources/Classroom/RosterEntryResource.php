<?php

declare(strict_types=1);

namespace App\Http\Resources\Classroom;

use App\Services\Classroom\RosterEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One roster row. The key list is the privacy contract of handover 44 and is
 * asserted exactly by tests: no email, ever.
 */
final class RosterEntryResource extends JsonResource
{
    /**
     * @return array{userId: int, displayName: string, role: string, joinedAt: string, lastActiveAt: string|null}
     */
    public function toArray(Request $request): array
    {
        /** @var RosterEntry $entry */
        $entry = $this->resource;

        return [
            'userId' => $entry->userId,
            'displayName' => $entry->displayName,
            'role' => $entry->role->value,
            'joinedAt' => $entry->joinedAt->toIso8601String(),
            'lastActiveAt' => $entry->lastActiveAt?->toIso8601String(),
        ];
    }
}
