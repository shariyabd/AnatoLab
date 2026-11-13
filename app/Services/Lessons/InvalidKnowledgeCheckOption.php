<?php

declare(strict_types=1);

namespace App\Services\Lessons;

use InvalidArgumentException;

/**
 * The option sent is not one of this knowledge check's options.
 *
 * Refused rather than graded as a miss: an id from another question is not an
 * answer to this one, and recording it as a wrong answer would put a mastery
 * penalty on a malformed request.
 */
final class InvalidKnowledgeCheckOption extends InvalidArgumentException {}
