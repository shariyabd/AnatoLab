<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Classroom;
use App\Models\ClassroomMember;
use App\Models\Lesson;
use App\Models\User;

/**
 * Class-scoped lessons (handover 44).
 *
 * Not registered as Lesson's policy — LessonPolicy already is, and it governs
 * the admin curriculum. ClassroomServiceProvider exposes these methods as the
 * `teach-lesson.*` abilities instead.
 *
 * A curriculum lesson (`classroom_id` null) is never editable here, by anyone:
 * the admin edits those through /admin.
 */
final class TeacherLessonPolicy
{
    public function create(User $user, Classroom $classroom): bool
    {
        return ! $classroom->isArchived() && ClassroomPolicy::teaches($user, $classroom);
    }

    public function view(User $user, Lesson $lesson): bool
    {
        $classroom = $lesson->classroom;

        if ($classroom === null) {
            return true;
        }

        if (ClassroomPolicy::teaches($user, $classroom)) {
            return true;
        }

        return ! $classroom->isArchived() && ClassroomMember::query()
            ->where('classroom_id', $classroom->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    public function update(User $user, Lesson $lesson): bool
    {
        return self::manages($user, $lesson);
    }

    public function delete(User $user, Lesson $lesson): bool
    {
        return self::manages($user, $lesson);
    }

    /**
     * The author or the class owner — both still holding the teacher role —
     * or an admin.
     */
    private static function manages(User $user, Lesson $lesson): bool
    {
        $classroom = $lesson->classroom;

        if ($classroom === null) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->isTeacher()) {
            return false;
        }

        return $lesson->author_id === $user->id || $classroom->teacher_id === $user->id;
    }
}
