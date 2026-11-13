<?php

declare(strict_types=1);

namespace App\Exceptions\Assessment;

/**
 * A result was asked for before the session was submitted.
 *
 * 403 by contract (handover 18, C2): the result reveals the answer key, and an
 * in-progress session is exactly when that must not happen.
 */
final class ResultNotReadyException extends AssessmentSessionException
{
    public function __construct(?string $message = null)
    {
        parent::__construct($message ?? 'The result is available once the session is submitted.');
        $this->translatedBy($message === null ? 'exams.errors.result_not_ready' : null);
    }

    public function status(): int
    {
        return 403;
    }
}
