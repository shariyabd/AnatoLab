<?php

declare(strict_types=1);

namespace App\Services\Classroom;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use InvalidArgumentException;

/**
 * Granting and removing the teacher role (handover 44).
 *
 * Only ever called from the admin area behind the `manage-teacher-role`
 * gate. Demoting keeps the teacher's classes — ClassroomPolicy then locks the
 * former teacher out — and can hand them to another teacher in the same step.
 */
final class TeacherRoleService
{
    public function __construct(private readonly ClassroomService $classrooms) {}

    /**
     * Students and teachers, teachers first; admins are not listed because
     * their role is not changed here.
     *
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateAccounts(?string $search = null, int $perPage = 25): LengthAwarePaginator
    {
        return User::query()
            ->whereIn('role', [UserRole::Teacher, UserRole::Student])
            ->when($search !== null && $search !== '', static fn ($query) => $query->where(
                static fn ($match) => $match
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%'),
            ))
            ->withCount('classroomsTaught')
            ->orderByDesc('role')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Every teacher, for the "reassign classes to" picker.
     *
     * @return list<array{id: int, name: string}>
     */
    public function teacherOptions(): array
    {
        return User::query()
            ->where('role', UserRole::Teacher)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(static fn (User $teacher): array => ['id' => $teacher->id, 'name' => $teacher->name])
            ->values()
            ->all();
    }

    /**
     * @throws InvalidArgumentException for any role other than student or teacher,
     *                                  or a reassignment target that is not a teacher
     */
    public function changeRole(User $account, UserRole $role, ?User $reassignTo = null): User
    {
        if (! in_array($role, [UserRole::Student, UserRole::Teacher], strict: true) || $account->isAdmin()) {
            throw new InvalidArgumentException('Only the student and teacher roles are changed here.');
        }

        if ($reassignTo !== null && ! $reassignTo->isTeacher()) {
            throw new InvalidArgumentException('Classes can only be reassigned to a teacher.');
        }

        $account->role = $role;
        $account->save();

        if ($role === UserRole::Student && $reassignTo !== null && ! $reassignTo->is($account)) {
            Classroom::query()
                ->where('teacher_id', $account->id)
                ->get()
                ->each(fn (Classroom $classroom): Classroom => $this->classrooms->reassign($classroom, $reassignTo));
        }

        return $account;
    }
}
