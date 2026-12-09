<?php

declare(strict_types=1);

namespace App\Http\Requests\Classroom;

/**
 * `POST /classes/join`. Any signed-in account may try a code; the route is
 * rate-limited (`classroom-join`).
 */
final class JoinClassroomRequest extends ClassroomRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20'],
        ];
    }

    public function code(): string
    {
        return (string) $this->validated('code');
    }
}
