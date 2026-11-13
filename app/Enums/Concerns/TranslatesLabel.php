<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

use Illuminate\Support\Str;

/**
 * A backed enum's human label, read from lang/<locale>/enums.php (handover 19).
 *
 * The key is `enums.<snake_enum_name>.<case value>`, e.g.
 * `enums.lesson_step_type.knowledge_check`. English is the base catalogue and
 * the fallback locale, so a Bangla string that has not been written yet reads
 * in English rather than as a raw key.
 *
 * `$locale` is optional so a Resource can call `label()` and get the request's
 * locale (Resources read `app()->getLocale()`, contract C3). A service must pass
 * the locale it was handed instead of relying on that (invariant 1).
 */
trait TranslatesLabel
{
    public function label(?string $locale = null): string
    {
        $key = 'enums.'.Str::snake(class_basename(self::class)).'.'.$this->value;
        $line = __($key, [], $locale);

        return is_string($line) && $line !== $key ? $line : Str::headline((string) $this->value);
    }
}
