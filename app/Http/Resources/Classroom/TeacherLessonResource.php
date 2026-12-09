<?php

declare(strict_types=1);

namespace App\Http\Resources\Classroom;

use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A class lesson on the teacher's lesson list.
 *
 * @mixin Lesson
 */
final class TeacherLessonResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Lesson $lesson */
        $lesson = $this->resource;
        $steps = $lesson->content['steps'] ?? [];

        return [
            'id' => (string) $lesson->id,
            'slug' => $lesson->slug,
            'title' => $lesson->title,
            'status' => $lesson->status->value,
            'statusLabel' => $lesson->status->label(),
            'stepCount' => is_array($steps) ? count($steps) : 0,
            'organName' => $lesson->relationLoaded('organ') ? $lesson->organ->translated('name') : null,
            'authorName' => $lesson->relationLoaded('author') ? $lesson->author?->name : null,
            'updatedAt' => $lesson->updated_at?->toIso8601String(),
        ];
    }
}
