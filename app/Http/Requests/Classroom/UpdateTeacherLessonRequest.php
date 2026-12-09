<?php

declare(strict_types=1);

namespace App\Http\Requests\Classroom;

use App\Models\Lesson;
use Illuminate\Validation\Rule;

/**
 * `PUT /teach/classes/{classroom}/lessons/{lesson}`: author or class owner
 * only, and never a curriculum lesson (TeacherLessonPolicy).
 */
final class UpdateTeacherLessonRequest extends StoreTeacherLessonRequest
{
    public function authorize(): bool
    {
        $lesson = $this->route('lesson');

        return $lesson instanceof Lesson && $this->actor()->can('teach-lesson.update', $lesson);
    }

    protected function uniqueSlug(): mixed
    {
        $lesson = $this->route('lesson');

        return Rule::unique('lessons', 'slug')->ignore($lesson instanceof Lesson ? $lesson->getKey() : null);
    }
}
