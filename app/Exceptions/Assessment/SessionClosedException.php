<?php

declare(strict_types=1);

namespace App\Exceptions\Assessment;

/** The session was submitted, or its time ran out, before this request. */
final class SessionClosedException extends AssessmentSessionException
{
    public function __construct(?string $message = null)
    {
        parent::__construct($message ?? 'This session is closed. Its result is ready.');
        $this->translatedBy($message === null ? 'exams.errors.session_closed' : null);
    }

    public function status(): int
    {
        return 409;
    }
}
