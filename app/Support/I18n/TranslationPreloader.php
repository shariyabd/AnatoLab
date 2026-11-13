<?php

declare(strict_types=1);

namespace App\Support\I18n;

use App\Models\Concerns\HasTranslations;
use App\Models\ContentTranslation;
use Closure;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use SplObjectStorage;
use UnitEnum;

/**
 * Loads one locale's translations for a whole object graph in a single query
 * (handover 19, contract C3).
 *
 * `HasTranslations::scopeWithTranslations()` covers a query you are about to
 * run. This covers a graph you already hold — a cached organ with its
 * structures, a quiz DTO with its questions and options, a mission definition
 * with its organ — so a Resource that then calls `translated()` on every node
 * reads from memory instead of issuing a query per field per row.
 *
 * It walks Eloquent models (and their loaded relations), collections, arrays,
 * and the public properties of plain DTOs, collects every model that uses
 * HasTranslations and has no `translations` relation loaded yet, and fills
 * that relation from one `content_translations` query. Rows with no
 * translation get an empty collection, so a later `translated()` falls back to
 * the base column without querying.
 *
 * English is the base columns, so for the default locale this does nothing.
 */
final class TranslationPreloader
{
    /** A DTO graph deeper than this is a bug, not content. */
    private const MAX_DEPTH = 12;

    /** @var array<class-string, bool> */
    private static array $translatableClasses = [];

    public static function load(string $locale, mixed ...$roots): void
    {
        $resolved = Locale::fromLoose($locale);

        if ($resolved === null || $resolved->isDefault()) {
            return;
        }

        /** @var SplObjectStorage<object, null> $seen */
        $seen = new SplObjectStorage;
        /** @var array<string, array<int, list<Model>>> $pending type => id => models */
        $pending = [];

        foreach ($roots as $root) {
            self::collect($root, $seen, $pending, 0);
        }

        if ($pending === []) {
            return;
        }

        /** @var EloquentCollection<int, ContentTranslation> $rows */
        $rows = ContentTranslation::query()
            ->where('locale', $resolved->value)
            ->where(static function (Builder $query) use ($pending): void {
                foreach ($pending as $type => $byId) {
                    $query->orWhere(static function (Builder $group) use ($type, $byId): void {
                        $group->where('translatable_type', $type)
                            ->whereIn('translatable_id', array_keys($byId));
                    });
                }
            })
            ->get();

        /** @var array<string, array<int, list<ContentTranslation>>> $grouped */
        $grouped = [];

        foreach ($rows as $row) {
            $grouped[$row->translatable_type][$row->translatable_id][] = $row;
        }

        foreach ($pending as $type => $byId) {
            foreach ($byId as $id => $models) {
                $translations = new EloquentCollection($grouped[$type][$id] ?? []);

                foreach ($models as $model) {
                    $model->setRelation('translations', $translations);
                }
            }
        }
    }

    /**
     * @param  SplObjectStorage<object, null>  $seen
     * @param  array<string, array<int, list<Model>>>  $pending
     */
    private static function collect(mixed $node, SplObjectStorage $seen, array &$pending, int $depth): void
    {
        if ($depth > self::MAX_DEPTH || $node === null || is_scalar($node)) {
            return;
        }

        if (is_array($node)) {
            foreach ($node as $child) {
                self::collect($child, $seen, $pending, $depth + 1);
            }

            return;
        }

        if (! is_object($node) || $node instanceof UnitEnum || $node instanceof DateTimeInterface || $node instanceof Closure) {
            return;
        }

        if ($seen->contains($node)) {
            return;
        }

        $seen->attach($node);

        if ($node instanceof JsonResource) {
            self::collect($node->resource, $seen, $pending, $depth + 1);

            return;
        }

        if ($node instanceof Collection) {
            foreach ($node->all() as $child) {
                self::collect($child, $seen, $pending, $depth + 1);
            }

            return;
        }

        if ($node instanceof Model) {
            if (self::isTranslatable($node) && $node->exists && ! $node->relationLoaded('translations')) {
                $key = $node->getKey();

                if (is_int($key) || (is_string($key) && ctype_digit($key))) {
                    $pending[$node->getMorphClass()][(int) $key][] = $node;
                }
            }

            foreach ($node->getRelations() as $name => $related) {
                if ($name === 'translations' || $name === 'pivot') {
                    continue;
                }

                self::collect($related, $seen, $pending, $depth + 1);
            }

            return;
        }

        // A plain DTO: its public properties, as seen from outside.
        foreach (get_object_vars($node) as $value) {
            self::collect($value, $seen, $pending, $depth + 1);
        }
    }

    private static function isTranslatable(Model $model): bool
    {
        $class = $model::class;

        return self::$translatableClasses[$class]
            ??= in_array(HasTranslations::class, class_uses_recursive($class), strict: true);
    }
}
