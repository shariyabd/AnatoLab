<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Health;

use App\Support\I18n\Locale;
use App\Support\I18n\TranslationCatalog;
use Illuminate\Support\Facades\App;

/**
 * Flash and error text for the health admin, from the bilingual
 * `health-admin` UI catalog (lang/{en,bn}/ui/health-admin.json) in the
 * request's locale.
 */
final class HealthAdminText
{
    public function __construct(private readonly TranslationCatalog $catalog) {}

    public function get(string $key): string
    {
        $locale = Locale::fromLoose(App::getLocale()) ?? Locale::default();
        $full = "health-admin.{$key}";

        return $this->catalog->get($full, $locale) ?? $full;
    }
}
