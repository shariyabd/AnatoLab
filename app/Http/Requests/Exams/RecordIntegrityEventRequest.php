<?php

declare(strict_types=1);

namespace App\Http\Requests\Exams;

use App\Enums\IntegrityEventType;
use Illuminate\Validation\Rule;

/**
 * POST /api/v1/assessments/{id}/integrity (C2).
 *
 * `detail` is optional display context; the service keeps at most ten scalar
 * entries of it.
 */
final class RecordIntegrityEventRequest extends ExamRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(IntegrityEventType::values())],
            'detail' => ['nullable', 'array', 'max:10'],
        ];
    }

    public function eventType(): string
    {
        return (string) $this->validated('type');
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(): array
    {
        $detail = $this->validated('detail');

        return is_array($detail) ? $detail : [];
    }
}
