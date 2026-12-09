<?php

declare(strict_types=1);

namespace App\Http\Requests\Classroom;

use App\Models\Classroom;
use App\Services\Classroom\ClassroomData;

/**
 * `POST /teach/classes`.
 */
class StoreClassroomRequest extends ClassroomRequest
{
    public function authorize(): bool
    {
        return $this->actor()->can('create', Classroom::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'join_enabled' => ['sometimes', 'boolean'],
        ];
    }

    public function classroomData(): ClassroomData
    {
        return ClassroomData::fromValidated($this->validated());
    }
}
