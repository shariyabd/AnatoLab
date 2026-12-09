<?php

declare(strict_types=1);

namespace App\Services\Health;

use App\Enums\ReviewStatus;
use DomainException;

/**
 * A review move the workflow does not allow (e.g. approving a draft that was
 * never submitted, or touching a retired statement).
 */
final class InvalidReviewTransition extends DomainException
{
    public static function from(ReviewStatus $from, string $action): self
    {
        return new self("Cannot {$action} health content that is [{$from->value}].");
    }

    public static function notAdmin(string $action): self
    {
        return new self("Only an administrator may {$action} health content.");
    }

    public static function notesRequired(): self
    {
        return new self('Review notes are required.');
    }
}
