<?php

declare(strict_types=1);

namespace App\Support\I18n;

use JsonException;
use RuntimeException;

/**
 * The UI string catalog shared with the Vue app (handover 19, contract C3).
 *
 * Every page or feature area owns one namespace file per locale:
 *
 *     lang/en/ui/<namespace>.json      complete — the source of truth
 *     lang/bn/ui/<namespace>.json      may lag; anything missing falls back
 *
 * A file holds a JSON object, nested or flat; it is flattened to dotted keys
 * prefixed by the namespace, so `lang/en/ui/shell.json` containing
 * `{"nav": {"explore": "Explore"}}` becomes `shell.nav.explore`. Leaves must
 * be strings. An empty string in a non-English file counts as "not translated
 * yet", so a translator can stub a key without blanking the English.
 *
 * `messages()` is what Inertia shares: the English catalog with the requested
 * locale's strings laid over it, so the client's lookup order is simply
 * "current locale → English → the key itself" without shipping two maps.
 *
 * Deliberately not a Laravel translation loader: the JSON is served to the
 * browser as-is, and Laravel's own `lang/<locale>/*.php` files (validation,
 * auth, …) stay server-side where they belong.
 */
final class TranslationCatalog
{
    private const NAMESPACE_PATTERN = '/^[a-z0-9][a-z0-9_-]*$/';

    private readonly string $root;

    /** @var array<string, array<string, string>> own strings by locale */
    private array $loaded = [];

    /** @var array<string, array<string, string>> merged strings by locale */
    private array $merged = [];

    public function __construct(?string $root = null)
    {
        $this->root = rtrim($root ?? lang_path(), '/');
    }

    /**
     * The full catalog for a locale, English underneath.
     *
     * @return array<string, string>
     */
    public function messages(Locale $locale): array
    {
        if (isset($this->merged[$locale->value])) {
            return $this->merged[$locale->value];
        }

        $base = $this->strings(Locale::default());

        return $this->merged[$locale->value] = $locale->isDefault()
            ? $base
            : array_replace($base, $this->strings($locale));
    }

    /** One string, with the same fallback the client applies; null if no locale has it. */
    public function get(string $key, Locale $locale): ?string
    {
        return $this->messages($locale)[$key] ?? null;
    }

    /**
     * Only the strings a locale's own files define — no fallback. Used by the
     * parity test and by anything that needs to know what is still untranslated.
     *
     * @return array<string, string>
     */
    public function strings(Locale $locale): array
    {
        if (isset($this->loaded[$locale->value])) {
            return $this->loaded[$locale->value];
        }

        $strings = [];

        foreach ($this->files($locale) as $namespace => $path) {
            $strings += $this->flatten($this->decode($path), $namespace, $path, $locale);
        }

        ksort($strings);

        return $this->loaded[$locale->value] = $strings;
    }

    /**
     * @return list<string>
     */
    public function namespaces(Locale $locale): array
    {
        return array_keys($this->files($locale));
    }

    /**
     * @return array<string, string> namespace => absolute path, sorted
     */
    private function files(Locale $locale): array
    {
        $paths = glob("{$this->root}/{$locale->value}/ui/*.json");

        if ($paths === false) {
            return [];
        }

        sort($paths);

        $files = [];

        foreach ($paths as $path) {
            $namespace = basename($path, '.json');

            if (preg_match(self::NAMESPACE_PATTERN, $namespace) !== 1) {
                throw new RuntimeException(
                    "UI catalog file [{$path}] has an invalid namespace; use lower-case kebab or snake case.",
                );
            }

            $files[$namespace] = $path;
        }

        return $files;
    }

    /**
     * @return array<mixed>
     */
    private function decode(string $path): array
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException("Cannot read UI catalog file [{$path}].");
        }

        try {
            $decoded = json_decode($contents, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException(
                "UI catalog file [{$path}] is not valid JSON: {$exception->getMessage()}",
                previous: $exception,
            );
        }

        if (! is_array($decoded) || ($decoded !== [] && array_is_list($decoded))) {
            throw new RuntimeException("UI catalog file [{$path}] must contain a JSON object.");
        }

        return $decoded;
    }

    /**
     * @param  array<mixed>  $tree
     * @return array<string, string>
     */
    private function flatten(array $tree, string $prefix, string $path, Locale $locale): array
    {
        $flat = [];

        foreach ($tree as $key => $value) {
            $full = "{$prefix}.{$key}";

            if (is_array($value)) {
                $flat += $this->flatten($value, $full, $path, $locale);

                continue;
            }

            if (! is_string($value)) {
                throw new RuntimeException("UI catalog key [{$full}] in [{$path}] must be a string.");
            }

            // An empty non-English string is a placeholder, not a translation.
            if ($value === '' && ! $locale->isDefault()) {
                continue;
            }

            $flat[$full] = $value;
        }

        return $flat;
    }
}
