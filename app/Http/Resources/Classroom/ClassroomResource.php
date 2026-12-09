<?php

declare(strict_types=1);

namespace App\Http\Resources\Classroom;

use App\Models\Classroom;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A class as the people who teach it see it (handover 44). Carries the join
 * code, so it is only ever returned from behind ClassroomPolicy::view.
 *
 * @mixin Classroom
 */
final class ClassroomResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Classroom $classroom */
        $classroom = $this->resource;

        return [
            'uuid' => $classroom->uuid,
            'name' => $classroom->name,
            'description' => $classroom->description,
            'joinCode' => $classroom->join_code,
            'joinEnabled' => $classroom->join_enabled,
            'archived' => $classroom->isArchived(),
            'memberCount' => (int) ($classroom->getAttribute('members_count') ?? 0),
            'lessonCount' => (int) ($classroom->getAttribute('lessons_count') ?? 0),
            'teacherName' => $classroom->relationLoaded('teacher') ? $classroom->teacher->name : '',
            'createdAt' => $classroom->created_at?->toIso8601String(),
        ];
    }
}
