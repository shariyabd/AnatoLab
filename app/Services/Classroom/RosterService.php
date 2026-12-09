<?php

declare(strict_types=1);

namespace App\Services\Classroom;

use App\Models\Classroom;
use App\Models\ClassroomMember;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Who is in a class, as the teacher may see it (handover 44).
 *
 * One query: members, their display names, and the time of their latest
 * learning event, so the roster does not grow a query per student.
 */
final class RosterService
{
    /**
     * @return Collection<int, RosterEntry>
     */
    public function roster(Classroom $classroom): Collection
    {
        return ClassroomMember::query()
            ->where('classroom_id', $classroom->id)
            ->with('user:id,name')
            ->withMax('learningEvents', 'occurred_at')
            ->orderBy('joined_at')
            ->get()
            ->map(static function (ClassroomMember $member): RosterEntry {
                $lastActive = $member->getAttribute('learning_events_max_occurred_at');

                return new RosterEntry(
                    userId: $member->user_id,
                    displayName: $member->user->name,
                    role: $member->role,
                    joinedAt: $member->joined_at,
                    lastActiveAt: is_string($lastActive) ? Carbon::parse($lastActive) : null,
                );
            })
            ->values();
    }
}
