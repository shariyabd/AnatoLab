<?php

declare(strict_types=1);

namespace App\Services\Lessons;

use RuntimeException;

/**
 * The step asked for is not a knowledge check with a graded question behind it.
 *
 * Covers an out-of-range index, a step of another type, and a knowledge check
 * no published question is bound to. The caller answers all three with a 404.
 */
final class KnowledgeCheckUnavailable extends RuntimeException {}
