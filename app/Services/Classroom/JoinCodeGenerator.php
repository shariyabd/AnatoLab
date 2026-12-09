<?php

declare(strict_types=1);

namespace App\Services\Classroom;

use App\Models\Classroom;
use Closure;
use RuntimeException;

/**
 * Class join codes (handover 44).
 *
 * Eight characters from an alphabet with no 0/O, 1/I/L lookalikes, so a code
 * read off a projector is typed correctly. 32^8 ≈ 10^12 codes; a clash is
 * retried rather than assumed impossible.
 */
final class JoinCodeGenerator
{
    public const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public const LENGTH = 8;

    private const MAX_ATTEMPTS = 10;

    /** @var Closure(): string */
    private readonly Closure $candidate;

    /**
     * @param  (Closure(): string)|null  $candidate  test seam: supplies candidate codes
     */
    public function __construct(?Closure $candidate = null)
    {
        $this->candidate = $candidate ?? static fn (): string => self::randomCode();
    }

    /**
     * A code no classroom currently holds.
     *
     * @throws RuntimeException after MAX_ATTEMPTS consecutive clashes
     */
    public function generateUniqueCode(): string
    {
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $code = ($this->candidate)();

            if (! Classroom::query()->where('join_code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Could not generate a unique join code.');
    }

    public static function randomCode(): string
    {
        $last = strlen(self::ALPHABET) - 1;
        $code = '';

        for ($index = 0; $index < self::LENGTH; $index++) {
            $code .= self::ALPHABET[random_int(0, $last)];
        }

        return $code;
    }

    /**
     * Upper-cases and strips spaces and dashes, so "abcd-2345" finds ABCD2345.
     */
    public static function normalise(string $input): string
    {
        return strtoupper((string) preg_replace('/[\s-]+/', '', $input));
    }
}
