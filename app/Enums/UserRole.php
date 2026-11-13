<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabel;

/**
 * Two roles, one users table.
 *
 * The audited inherited codebase ran a second `admins` table with its own guard
 * and middleware; docs/architecture.md §14 rejects that. A role column is
 * enough for a platform with exactly two kinds of account, and it keeps
 * ownership checks in one place.
 */
enum UserRole: string
{
    use TranslatesLabel;

    case Student = 'student';
    case Admin = 'admin';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
