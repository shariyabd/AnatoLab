<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\ContentTranslation;
use App\Support\I18n\Locale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\App;
use InvalidArgumentException;
use JsonException;

/**
 * Translatable content columns (handover 19, contract C3).
 *
 * The model's own columns are the English source of truth. Every other locale
 * lives in `content_translations`, one row per (model, locale, field), and an
 * untranslated field falls back to the column — a half-translated organ reads
 * as half Bangla, half English, never as blanks.
 *
 * Using it:
 *
 *     class Organ extends Model
 *     {
 *         use HasTranslations;
 *
 *         public function translatable(): array
 *         {
 *             return ['name', 'description', 'key_facts'];
 *         }
 *     }
 *
 *     // Reading — list endpoints eager-load one locale, so no N+1:
 *     Organ::query()->withTranslations($locale)->get()
 *         ->map(fn (Organ $organ) => $organ->translated('name', $locale));
 *
 *     // Writing — seeders:
 *     $organ->setTranslations('bn', ['name' => 'হৃৎপিণ্ড', 'key_facts' => [...]]);
 *
 * JSON fields: a field whose base column is cast to array/json/object/
 * collection is stored JSON-encoded and handed back decoded, in the same shape
 * as the base attribute.
 *
 * Resources pass `app()->getLocale()` (or rely on the default below); services
 * take `string $locale` as an argument and never look it up (invariant 1).
 *
 * @phpstan-require-extends \Illuminate\Database\Eloquent\Model
 */
trait HasTranslations
{
    /**
     * The columns that may be translated.
     *
     * @return list<string>
     */
    abstract public function translatable(): array;

    /**
     * Drop a model's translations with it: the morph relation has no foreign
     * key to cascade. A soft delete keeps them, so a restore is lossless.
     */
    public static function bootHasTranslations(): void
    {
        static::deleted(static function (self $model): void {
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                return;
            }

            $model->translations()->delete();
        });
    }

    /**
     * @return MorphMany<ContentTranslation, $this>
     */
    public function translations(): MorphMany
    {
        return $this->morphMany(ContentTranslation::class, 'translatable');
    }

    /**
     * Eager-load one locale's translations for every row of the query.
     *
     * English needs nothing — it is the base columns — so the scope adds no
     * query for it. Rows loaded this way answer `translated()` from memory; a
     * locale other than the one loaded then falls back to the base column
     * rather than issuing a query per row.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithTranslations(Builder $query, string $locale): Builder
    {
        $resolved = self::resolveTranslationLocale($locale);

        if ($resolved->isDefault()) {
            return $query;
        }

        return $query->with([
            'translations' => static fn (Relation $relation) => $relation->where('locale', $resolved->value),
        ]);
    }

    /**
     * A field in the given locale (default: the application locale), falling
     * back to the base column when there is no translation.
     */
    public function translated(string $field, ?string $locale = null): mixed
    {
        $this->assertTranslatable($field);

        $resolved = self::resolveTranslationLocale($locale ?? App::getLocale());
        $base = $this->getAttribute($field);

        if ($resolved->isDefault()) {
            return $base;
        }

        $raw = $this->translationValue($field, $resolved);

        if ($raw === null || $raw === '') {
            return $base;
        }

        if (! $this->isJsonTranslatable($field)) {
            return $raw;
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            // A malformed row must not take a page down; the English stands in.
            return $base;
        }

        $cast = $this->translationCast($field);

        return match (true) {
            str_contains($cast, 'collection') && is_array($decoded) => collect($decoded),
            $cast === 'object' || $cast === 'encrypted:object' => json_decode($raw, false),
            default => $decoded,
        };
    }

    /**
     * Every translatable field in one locale, with fallbacks applied.
     *
     * @return array<string, mixed>
     */
    public function translatedAttributes(?string $locale = null): array
    {
        $values = [];

        foreach ($this->translatable() as $field) {
            $values[$field] = $this->translated($field, $locale);
        }

        return $values;
    }

    /**
     * Store (or replace) one field's translation. For seeders and admin
     * writes. Passing the default locale is refused: English is the base
     * column, and a second English copy would silently disagree with it.
     */
    public function setTranslation(string $locale, string $field, mixed $value): ContentTranslation
    {
        $this->assertTranslatable($field);

        $resolved = self::resolveTranslationLocale($locale);

        if ($resolved->isDefault()) {
            throw new InvalidArgumentException(
                "[{$resolved->value}] is the base locale; write [{$field}] to the model's own column.",
            );
        }

        if ($value !== null && ! is_string($value)) {
            if (! $this->isJsonTranslatable($field)) {
                throw new InvalidArgumentException(
                    "Field [{$field}] is not a JSON column; its translation must be a string.",
                );
            }

            $value = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        /** @var ContentTranslation $row */
        $row = $this->translations()->updateOrCreate(
            ['locale' => $resolved->value, 'field' => $field],
            ['value' => $value],
        );

        $this->syncLoadedTranslation($row);

        return $row;
    }

    /**
     * @param  array<string, mixed>  $values  field => value
     */
    public function setTranslations(string $locale, array $values): void
    {
        foreach ($values as $field => $value) {
            $this->setTranslation($locale, $field, $value);
        }
    }

    private function translationValue(string $field, Locale $locale): ?string
    {
        if ($this->relationLoaded('translations')) {
            /** @var Collection<int, ContentTranslation> $loaded */
            $loaded = $this->getRelation('translations');

            return $loaded
                ->first(static fn (ContentTranslation $row): bool => $row->locale === $locale->value && $row->field === $field)
                ?->value;
        }

        if (! $this->exists) {
            return null;
        }

        /** @var string|null $value */
        $value = $this->translations()
            ->where('locale', $locale->value)
            ->where('field', $field)
            ->value('value');

        return $value;
    }

    private function syncLoadedTranslation(ContentTranslation $row): void
    {
        if (! $this->relationLoaded('translations')) {
            return;
        }

        /** @var Collection<int, ContentTranslation> $loaded */
        $loaded = $this->getRelation('translations');

        $this->setRelation('translations', $loaded
            ->reject(static fn (ContentTranslation $existing): bool => $existing->locale === $row->locale && $existing->field === $row->field)
            ->push($row)
            ->values());
    }

    private function isJsonTranslatable(string $field): bool
    {
        $cast = $this->translationCast($field);

        return in_array($cast, ['array', 'json', 'object', 'collection'], strict: true)
            || str_starts_with($cast, 'encrypted:')
            || str_contains($cast, 'asarrayobject')
            || str_contains($cast, 'ascollection');
    }

    private function translationCast(string $field): string
    {
        return strtolower(trim($this->getCasts()[$field] ?? ''));
    }

    private function assertTranslatable(string $field): void
    {
        if (! in_array($field, $this->translatable(), strict: true)) {
            throw new InvalidArgumentException(
                sprintf('[%s] is not translatable on %s.', $field, static::class),
            );
        }
    }

    private static function resolveTranslationLocale(string $locale): Locale
    {
        return Locale::fromLoose($locale)
            ?? throw new InvalidArgumentException("Unsupported locale [{$locale}].");
    }
}
