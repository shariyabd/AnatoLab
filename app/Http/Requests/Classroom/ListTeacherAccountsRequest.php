<?php

declare(strict_types=1);

namespace App\Http\Requests\Classroom;

/**
 * `GET /admin/teachers`: the optional search box.
 */
final class ListTeacherAccountsRequest extends ClassroomRequest
{
    public function authorize(): bool
    {
        return $this->actor()->can('manage-teacher-role');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function search(): ?string
    {
        $search = $this->validated('search');

        return is_string($search) && trim($search) !== '' ? trim($search) : null;
    }
}
