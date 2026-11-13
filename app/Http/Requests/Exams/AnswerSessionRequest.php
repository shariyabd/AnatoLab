<?php

declare(strict_types=1);

namespace App\Http\Requests\Exams;

use App\Services\Assessment\AttemptData;
use Illuminate\Support\Facades\App;

/**
 * POST /api/v1/assessments/{id}/answers (C2).
 *
 * Like RecordAttemptRequest: *what was picked* and *how it went*, never
 * whether it was right. Ids are validated for shape only; the service resolves
 * each one through the question and drops anything that does not belong.
 */
final class AnswerSessionRequest extends ExamRequest
{
    /** One hour — the same cap as the quiz. */
    private const MAX_TIME_SPENT_MS = 3_600_000;

    private const MAX_ANSWER_LENGTH = 1_000;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'question_id' => ['required', 'integer', 'min:1'],
            'selected_option_id' => ['nullable', 'integer', 'min:1'],
            'selected_structure_id' => ['nullable', 'integer', 'min:1'],
            'answer_text' => ['nullable', 'string', 'max:'.self::MAX_ANSWER_LENGTH],
            'time_spent_ms' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_TIME_SPENT_MS],
            'hint_used' => ['nullable', 'boolean'],
            'flagged' => ['nullable', 'boolean'],
        ];
    }

    public function questionId(): int
    {
        return (int) $this->validated('question_id');
    }

    /** Null when the client did not send it: the service then keeps the current flag. */
    public function flagged(): ?bool
    {
        $flagged = $this->validated('flagged');

        return $flagged === null ? null : (bool) $flagged;
    }

    public function toData(): AttemptData
    {
        $validated = $this->validated();

        return new AttemptData(
            questionId: (int) $validated['question_id'],
            selectedStructureId: isset($validated['selected_structure_id']) ? (int) $validated['selected_structure_id'] : null,
            selectedOptionId: isset($validated['selected_option_id']) ? (int) $validated['selected_option_id'] : null,
            answerText: trim((string) ($validated['answer_text'] ?? '')),
            timeSpentMs: isset($validated['time_spent_ms']) ? (int) $validated['time_spent_ms'] : null,
            hintUsed: (bool) ($validated['hint_used'] ?? false),
            locale: App::getLocale(),
        );
    }
}
