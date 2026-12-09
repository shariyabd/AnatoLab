<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ClassroomMemberRole;
use App\Models\Classroom;
use App\Models\ClassroomMember;
use App\Models\User;

/**
 * Who may run a class (handover 44).
 *
 * The owner teacher, a co-teacher member, or an admin. Ownership alone is not
 * enough: the account must still hold the teacher role, so demoting a teacher
 * keeps their classes in the database but locks them out until an admin
 * reassigns the class or restores the role.
 */
final class ClassroomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isTeacher() || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isTeacher() || $user->isAdmin();
    }

    public function view(User $user, Classroom $classroom): bool
    {
        return self::teaches($user, $classroom);
    }

    public function update(User $user, Classroom $classroom): bool
    {
        return self::teaches($user, $classroom);
    }

    public function archive(User $user, Classroom $classroom): bool
    {
        return self::teaches($user, $classroom);
    }

    public function manageMembers(User $user, Classroom $classroom): bool
    {
        return self::teaches($user, $classroom);
    }

    /**
     * The one definition of "teaches this class", shared with
     * TeacherLessonPolicy and the `view-student-learning` gate.
     */
    public static function teaches(User $user, Classroom $classroom): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->isTeacher()) {
            return false;
        }

        if ($classroom->teacher_id === $user->id) {
            return true;
        }

        return ClassroomMember::query()
            ->where('classroom_id', $classroom->id)
            ->where('user_id', $user->id)
            ->where('role', ClassroomMemberRole::CoTeacher)
            ->exists();
    }

    /**
     * Whether `$user` is a student member of the class.
     */
    public static function hasStudent(Classroom $classroom, User $user): bool
    {
        return ClassroomMember::query()
            ->where('classroom_id', $classroom->id)
            ->where('user_id', $user->id)
            ->where('role', ClassroomMemberRole::Student)
            ->exists();
    }
}
