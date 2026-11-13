<?php

declare(strict_types=1);

namespace App\Exceptions\Assessment;

/**
 * The question sits in an exam the student has open, so grading it anywhere
 * else would hand them that exam's answer key.
 */
final class QuestionInOpenExamException extends AssessmentSessionException
{
    public function __construct(?string $message = null)
    {
        parent::__construct($message ?? 'This question is part of an exam you are taking. Finish the exam first.');
        $this->translatedBy($message === null ? 'exams.errors.question_in_open_exam' : null);
    }

    public function status(): int
    {
        return 409;
    }
}
