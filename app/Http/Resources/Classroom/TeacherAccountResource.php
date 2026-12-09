<?php

declare(strict_types=1);

namespace App\Http\Resources\Classroom;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One account on the admin's teacher-management page. Admin-only, so the
 * email is shown to help tell two people with the same name apart.
 *
 * @mixin User
 */
final class TeacherAccountResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'roleLabel' => $user->role->label(),
            'classCount' => (int) ($user->getAttribute('classrooms_taught_count') ?? 0),
        ];
    }
}
