<?php

declare(strict_types=1);

namespace App\Exceptions\Assessment;

use Illuminate\Http\JsonResponse;

/** The answered question is not one this session asked. */
final class QuestionNotInSessionException extends AssessmentSessionException
{
    public function __construct(?string $message = null)
    {
        parent::__construct($message ?? 'That question is not part of this session.');
        $this->translatedBy($message === null ? 'exams.errors.question_not_in_session' : null);
    }

    public function status(): int
    {
        return 422;
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->displayMessage(),
            'errors' => ['question_id' => [$this->displayMessage()]],
        ], $this->status());
    }
}
