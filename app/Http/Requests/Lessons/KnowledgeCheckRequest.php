<?php

declare(strict_types=1);

namespace App\Http\Requests\Lessons;

/**
 * `POST /api/v1/lessons/{lesson}/steps/{step}/check` — one knowledge-check answer.
 *
 * The client sends which option it picked and nothing else. Whether that
 * option is right is decided by LessonService through AssessmentService, from
 * the question's own key; nothing the client could send contributes to the
 * verdict (invariant 4).
 */
final class KnowledgeCheckRequest extends LessonRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'option' => ['required', 'integer', 'min:1'],
        ];
    }

    public function optionId(): int
    {
        return (int) $this->validated('option');
    }
}
