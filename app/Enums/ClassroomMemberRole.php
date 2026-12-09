<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabel;

/**
 * A member's role inside one classroom (handover 44).
 *
 * Distinct from UserRole: a co-teacher of one class may be an ordinary
 * student account everywhere else.
 */
enum ClassroomMemberRole: string
{
    use TranslatesLabel;

    case Student = 'student';
    case CoTeacher = 'co_teacher';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
