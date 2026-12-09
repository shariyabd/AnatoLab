<?php

declare(strict_types=1);

namespace App\Services\Classroom;

use App\Enums\ClassroomMemberRole;
use Illuminate\Support\Carbon;

/**
 * One row of a class roster (handover 44).
 *
 * Deliberately has no email, no locale and nothing from outside the product's
 * own learning data: this is everything a teacher may know about a member.
 */
final readonly class RosterEntry
{
    public function __construct(
        public int $userId,
        public string $displayName,
        public ClassroomMemberRole $role,
        public Carbon $joinedAt,
        public ?Carbon $lastActiveAt = null,
    ) {}
}
