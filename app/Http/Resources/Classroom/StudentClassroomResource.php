<?php

declare(strict_types=1);

namespace App\Http\Resources\Classroom;

use App\Models\Classroom;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A class as a student sees it: the teacher's display name only — no email,
 * no join code, no other members.
 *
 * @mixin Classroom
 */
final class StudentClassroomResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Classroom $classroom */
        $classroom = $this->resource;

        return [
            'id' => $classroom->uuid,
            'name' => $classroom->name,
            'teacherName' => $classroom->teacher->name,
            'lessons' => $this->whenLoaded('lessons', static fn (): array => $classroom->lessons
                ->map(static fn (Lesson $lesson): array => [
                    'slug' => $lesson->slug,
                    'title' => $lesson->title,
                    'estimatedMinutes' => $lesson->estimated_minutes,
                ])
                ->values()
                ->all()),
        ];
    }
}
