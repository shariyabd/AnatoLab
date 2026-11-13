<?php

declare(strict_types=1);

namespace App\Http\Resources\Concerns;

use App\Support\I18n\TranslationPreloader;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\App;

/**
 * For a Resource that emits translated content (handover 19, contract C3).
 *
 * Resources read the application locale (services take it as an argument).
 * Reading `translated()` row by row would be a query per field per row, so
 * this makes sure a locale's translations are loaded for the whole graph
 * first, in one query:
 *
 * - `::collection()` preloads every item before the collection is built, so a
 *   list of forty questions is one translation query, not forty;
 * - `preloadTranslations()` does the same for a single resource's graph, and
 *   is a no-op when a parent collection or a locale-aware service already
 *   loaded it.
 *
 * English is the base columns: both are free for `en`.
 *
 * @phpstan-require-extends \Illuminate\Http\Resources\Json\JsonResource
 */
trait TranslatesContent
{
    /**
     * @param  mixed  $resource
     * @return AnonymousResourceCollection
     */
    public static function collection($resource)
    {
        TranslationPreloader::load(App::getLocale(), $resource);

        return parent::collection($resource);
    }

    protected function preloadTranslations(): void
    {
        TranslationPreloader::load(App::getLocale(), $this->resource);
    }

    protected static function locale(): string
    {
        return App::getLocale();
    }
}
