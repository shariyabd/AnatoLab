<?php

declare(strict_types=1);

namespace App\Http\Requests\Classroom;

/**
 * `PUT /teach/classes/{classroom}`. Same fields as creating a class.
 */
final class UpdateClassroomRequest extends StoreClassroomRequest
{
    public function authorize(): bool
    {
        $classroom = $this->routeClassroom();

        return $classroom !== null && $this->actor()->can('update', $classroom);
    }
}
