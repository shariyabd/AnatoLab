<?php

declare(strict_types=1);

namespace App\Http\Requests\Classroom;

use App\Models\Classroom;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use RuntimeException;

/**
 * Shared plumbing for the classroom requests (handover 44): turns the session
 * into the typed User the services take (invariant 1).
 */
abstract class ClassroomRequest extends FormRequest
{
    public function actor(): User
    {
        $user = $this->user();

        if (! $user instanceof User) {
            throw new RuntimeException('A classroom request reached a controller without an authenticated user.');
        }

        return $user;
    }

    protected function routeClassroom(): ?Classroom
    {
        $classroom = $this->route('classroom');

        return $classroom instanceof Classroom ? $classroom : null;
    }

    /**
     * @return array<string, mixed>
     */
    abstract public function rules(): array;
}
