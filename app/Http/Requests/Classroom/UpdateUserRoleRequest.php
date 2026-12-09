<?php

declare(strict_types=1);

namespace App\Http\Requests\Classroom;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Validation\Rule;

/**
 * `PUT /admin/users/{user}/role` — the only way an account becomes a teacher.
 *
 * `admin` is not an accepted value: this route grants and removes the teacher
 * role and nothing else, and it never touches an admin's account.
 */
final class UpdateUserRoleRequest extends ClassroomRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target instanceof User && $this->actor()->can('manage-teacher-role', $target);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in([UserRole::Student->value, UserRole::Teacher->value])],
            'reassign_to' => [
                'nullable', 'integer',
                Rule::exists('users', 'id')->where('role', UserRole::Teacher->value),
            ],
        ];
    }

    public function role(): UserRole
    {
        return UserRole::from((string) $this->validated('role'));
    }

    public function reassignTo(): ?User
    {
        $id = $this->validated('reassign_to');

        return $id === null ? null : User::query()->find((int) $id);
    }
}
