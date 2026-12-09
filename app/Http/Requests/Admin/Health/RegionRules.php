<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Health;

/**
 * Validation for a `regions` list: null (everywhere) or ISO 3166-1 alpha-2
 * codes.
 */
final class RegionRules
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'regions' => ['nullable', 'array', 'max:50'],
            'regions.*' => ['required', 'string', 'regex:/^[A-Za-z]{2}$/'],
        ];
    }

    /**
     * Upper-cased and de-duplicated, or null for "everywhere".
     *
     * @return list<string>|null
     */
    public static function normalise(mixed $regions): ?array
    {
        if (! is_array($regions) || $regions === []) {
            return null;
        }

        return array_values(array_unique(array_map(static fn (mixed $code): string => strtoupper((string) $code), $regions)));
    }
}
