<?php

declare(strict_types=1);

namespace App\Http\Requests\Exams;

use App\Enums\AssessmentMode;
use App\Enums\AssessmentScope;
use App\Services\Assessment\SessionOptions;
use Illuminate\Validation\Rule;

/**
 * POST /api/v1/assessments (C2).
 *
 * Only the three randomly-selected scopes are accepted here; an `ai` session is
 * created from a question list by the AI practice endpoint, never from a
 * scope a client names.
 *
 * There is deliberately no `title`: the session title is printed on the
 * certificate, so it is always the server's ("Heart exam"). A client-chosen
 * one would let a student certify themselves as anything at all.
 */
final class StartSessionRequest extends ExamRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'scope_type' => ['required', 'string', Rule::in(AssessmentScope::selectable())],
            'scope_slug' => [
                Rule::requiredIf(fn (): bool => in_array($this->input('scope_type'), [
                    AssessmentScope::Organ->value,
                    AssessmentScope::System->value,
                ], true)),
                'nullable',
                'string',
                'max:120',
                'regex:/^[a-z0-9-]+$/',
            ],
            'mode' => ['required', 'string', Rule::in(AssessmentMode::values())],
            'question_count' => [
                'required',
                'integer',
                'min:'.SessionOptions::MIN_QUESTIONS,
                'max:'.SessionOptions::MAX_QUESTIONS,
            ],
            'difficulty' => ['nullable', 'integer', 'between:1,3'],
            'timed' => ['required', 'boolean'],
            'proctored' => ['required', 'boolean'],
        ];
    }

    public function toOptions(): SessionOptions
    {
        return SessionOptions::fromValidated($this->validated());
    }
}
