<?php

declare(strict_types=1);

namespace App\Http\Requests\Classroom;

use App\Enums\LessonStatus;
use App\Enums\OrganStatus;
use App\Http\Requests\Admin\StoreLessonRequest;
use App\Services\Classroom\LessonData;
use Illuminate\Validation\Rule;

/**
 * `POST /teach/classes/{classroom}/lessons`.
 *
 * Reuses the admin lesson editor's rules by composition
 * (StoreLessonRequest::sharedRules()) so a class lesson has exactly the shape
 * LessonService and the lesson page already read.
 */
class StoreTeacherLessonRequest extends ClassroomRequest
{
    public function authorize(): bool
    {
        $classroom = $this->routeClassroom();

        return $classroom !== null && $this->actor()->can('teach-lesson.create', $classroom);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'organ_id' => [
                'required', 'integer',
                Rule::exists('organs', 'id')->where('status', OrganStatus::Published->value),
            ],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/', $this->uniqueSlug()],
            ...StoreLessonRequest::sharedRules(),
            'status' => ['required', Rule::enum(LessonStatus::class)],
        ];
    }

    public function lessonData(): LessonData
    {
        return LessonData::fromValidated($this->validated());
    }

    protected function uniqueSlug(): mixed
    {
        return Rule::unique('lessons', 'slug');
    }
}
