<?php

declare(strict_types=1);

namespace App\Services\Classroom;

use App\Enums\ClassroomMemberRole;
use App\Enums\LessonStatus;
use App\Models\Classroom;
use App\Models\ClassroomMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Classes: creating, editing, archiving, and who belongs to them (handover 44).
 *
 * Takes every account as a typed argument (invariant 1). Authorization is
 * the caller's job (ClassroomPolicy); this class assumes the action is allowed.
 *
 * Join codes are never logged or written to learning events.
 */
final class ClassroomService
{
    /** Students per class, co-teachers not counted. */
    public const MAX_STUDENTS = 60;

    public function __construct(private readonly JoinCodeGenerator $codes) {}

    public function create(User $teacher, ClassroomData $data): Classroom
    {
        $classroom = new Classroom([
            'name' => $data->name,
            'description' => $data->description,
            'join_enabled' => $data->joinEnabled,
        ]);
        $classroom->teacher_id = $teacher->id;
        $classroom->join_code = $this->codes->generateUniqueCode();
        $classroom->save();

        return $classroom;
    }

    public function update(Classroom $classroom, ClassroomData $data): Classroom
    {
        $classroom->fill([
            'name' => $data->name,
            'description' => $data->description,
            'join_enabled' => $data->joinEnabled,
        ]);
        $classroom->save();

        return $classroom;
    }

    /**
     * Archived, not deleted: members, lessons and every learning record made
     * in the class are kept. An archived class cannot be joined.
     */
    public function archive(Classroom $classroom): void
    {
        if ($classroom->archived_at === null) {
            $classroom->archived_at = Carbon::now();
            $classroom->save();
        }
    }

    /**
     * A fresh code; the old one stops working immediately.
     */
    public function rotateJoinCode(Classroom $classroom): string
    {
        $classroom->join_code = $this->codes->generateUniqueCode();
        $classroom->save();

        return $classroom->join_code;
    }

    /**
     * @throws InvalidJoinCode when no joinable class has the code
     * @throws ClassroomFull when the class already has MAX_STUDENTS students
     * @throws AlreadyMember when the account already belongs to or teaches the class
     */
    public function join(User $student, string $code): Classroom
    {
        $normalised = JoinCodeGenerator::normalise($code);

        return DB::transaction(function () use ($student, $normalised): Classroom {
            $classroom = Classroom::query()
                ->where('join_code', $normalised)
                ->lockForUpdate()
                ->first();

            if ($classroom === null || $classroom->isArchived() || ! $classroom->join_enabled) {
                throw new InvalidJoinCode('No joinable class has that code.');
            }

            if ($classroom->teacher_id === $student->id || $this->isMember($classroom, $student)) {
                throw new AlreadyMember('Already a member of this class.');
            }

            $students = ClassroomMember::query()
                ->where('classroom_id', $classroom->id)
                ->where('role', ClassroomMemberRole::Student)
                ->count();

            if ($students >= self::MAX_STUDENTS) {
                throw new ClassroomFull('This class is full.');
            }

            $member = new ClassroomMember([
                'classroom_id' => $classroom->id,
                'user_id' => $student->id,
                'role' => ClassroomMemberRole::Student,
                'joined_at' => Carbon::now(),
            ]);
            $member->save();

            return $classroom;
        });
    }

    public function removeMember(Classroom $classroom, User $member): void
    {
        ClassroomMember::query()
            ->where('classroom_id', $classroom->id)
            ->where('user_id', $member->id)
            ->delete();
    }

    public function leave(User $student, Classroom $classroom): void
    {
        $this->removeMember($classroom, $student);
    }

    /**
     * Hand a class to another teacher — how an admin recovers the classes of
     * a demoted teacher.
     */
    public function reassign(Classroom $classroom, User $teacher): Classroom
    {
        $classroom->teacher_id = $teacher->id;
        $classroom->save();

        // A co-teacher who becomes the owner no longer needs the membership row.
        $this->removeMember($classroom, $teacher);

        return $classroom;
    }

    public function isMember(Classroom $classroom, User $user): bool
    {
        return ClassroomMember::query()
            ->where('classroom_id', $classroom->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    /**
     * The classes on a teacher's home page: owned and co-taught, archived
     * last. An admin sees every class.
     *
     * @return Collection<int, Classroom>
     */
    public function classesFor(User $teacher): Collection
    {
        return Classroom::query()
            ->when(! $teacher->isAdmin(), static fn ($query) => $query->where(
                static fn ($owned) => $owned
                    ->where('teacher_id', $teacher->id)
                    ->orWhereIn('id', ClassroomMember::query()
                        ->where('user_id', $teacher->id)
                        ->where('role', ClassroomMemberRole::CoTeacher)
                        ->select('classroom_id')),
            ))
            ->with('teacher:id,name')
            ->withCount(['members', 'lessons'])
            // Nulls sort first ascending: active classes, then archived ones.
            ->orderBy('archived_at')
            ->orderBy('name')
            ->get();
    }

    /**
     * The active classes a student has joined, optionally with their
     * published lessons.
     *
     * @return Collection<int, Classroom>
     */
    public function classesForStudent(User $student, bool $withLessons = true): Collection
    {
        return Classroom::query()
            ->active()
            ->whereIn('id', ClassroomMember::query()->where('user_id', $student->id)->select('classroom_id'))
            ->with('teacher:id,name')
            ->when($withLessons, static fn ($query) => $query->with([
                'lessons' => static fn ($lessons) => $lessons
                    ->where('status', LessonStatus::Published)
                    ->orderBy('title'),
            ]))
            ->orderBy('name')
            ->get();
    }
}
