<?php

declare(strict_types=1);

namespace App\Exceptions\Assessment;

use Illuminate\Http\JsonResponse;

/** The requested scope and difficulty have no servable question. */
final class NoQuestionsAvailableException extends AssessmentSessionException
{
    public function __construct(?string $message = null)
    {
        parent::__construct($message ?? 'No questions are available for that choice yet. Try another organ, system or difficulty.');
        $this->translatedBy($message === null ? 'exams.errors.no_questions' : null);
    }

    public function status(): int
    {
        return 422;
    }

    /**
     * Shaped like a validation error so a form can show it beside the scope.
     */
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->displayMessage(),
            'errors' => ['scope_type' => [$this->displayMessage()]],
        ], $this->status());
    }
}
