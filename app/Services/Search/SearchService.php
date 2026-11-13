<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Models\AnatomicalStructure;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\Question;
use App\Support\I18n\Locale;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;

/**
 * Title search across the published catalogue — organs, their structures,
 * lessons and quizzes — for the shell's command palette.
 *
 * **Published only, all the way up.** A published structure on a draft organ
 * is not reachable from Explore, so it is not a result either; the same holds
 * for lessons. A draft must not become discoverable by guessing its name.
 *
 * A quiz is not a table: it is "an organ with published questions"
 * (AssessmentService::listQuizzes()), so the quiz group is an organ query
 * constrained by a subquery on questions. No answer-key column is selected.
 *
 * `LIKE` rather than a full-text index: the catalogue is a few hundred rows,
 * and a substring match is what a student typing "ventr" expects. `%` and `_`
 * are stripped from the term rather than escaped: SQLite has no default LIKE
 * escape character, and no anatomical name contains either.
 *
 * Bilingual (handover 19, C3): in a non-English locale a row also matches on
 * its translated name or title, and results are titled in that locale. The
 * English name still matches, so "aorta" finds the aorta for a Bangla reader.
 */
final class SearchService
{
    public const PER_TYPE = 5;

    public const MIN_LENGTH = 2;

    /**
     * @return Collection<int, SearchResult>
     */
    public function search(string $term, int $perType = self::PER_TYPE, string $locale = 'en'): Collection
    {
        $term = trim(str_replace(['%', '_', '\\'], '', $term));

        if (mb_strlen($term) < self::MIN_LENGTH) {
            /** @var Collection<int, SearchResult> $empty */
            $empty = collect();

            return $empty;
        }

        $pattern = '%'.$term.'%';
        $resolved = Locale::fromLoose($locale) ?? Locale::default();

        return $this->organs($pattern, $perType, $resolved)
            ->concat($this->structures($pattern, $perType, $resolved))
            ->concat($this->lessons($pattern, $perType, $resolved))
            ->concat($this->quizzes($pattern, $perType, $resolved))
            ->values();
    }

    /**
     * @return Collection<int, SearchResult>
     */
    private function organs(string $pattern, int $limit, Locale $locale): Collection
    {
        $organs = Organ::query()
            ->published()
            ->with('bodySystem')
            ->where(fn (Builder $query) => $this->translatedMatch($query
                ->where('name', 'like', $pattern)
                ->orWhere('scientific_name', 'like', $pattern), ['name'], $pattern, $locale))
            ->orderBy('name')
            ->limit($limit)
            ->get();

        TranslationPreloader::load($locale->value, $organs);

        return $organs
            ->map(static fn (Organ $organ): SearchResult => new SearchResult(
                type: SearchResult::TYPE_ORGAN,
                title: (string) $organ->translated('name', $locale->value),
                subtitle: (string) $organ->bodySystem->translated('name', $locale->value),
                href: '/explore/'.$organ->slug,
            ))
            ->values();
    }

    /**
     * @return Collection<int, SearchResult>
     */
    private function structures(string $pattern, int $limit, Locale $locale): Collection
    {
        $structures = AnatomicalStructure::query()
            ->published()
            ->whereIn('organ_id', Organ::query()->published()->select('id'))
            ->with('organ')
            ->where(fn (Builder $query) => $this->translatedMatch($query
                ->where('name', 'like', $pattern)
                ->orWhere('ta_term', 'like', $pattern)
                ->orWhere('scientific_name', 'like', $pattern), ['name'], $pattern, $locale))
            ->orderBy('name')
            ->limit($limit)
            ->get();

        TranslationPreloader::load($locale->value, $structures);

        return $structures
            ->map(static fn (AnatomicalStructure $structure): SearchResult => new SearchResult(
                type: SearchResult::TYPE_STRUCTURE,
                title: (string) $structure->translated('name', $locale->value),
                subtitle: (string) $structure->organ->translated('name', $locale->value),
                href: '/explore/'.$structure->organ->slug.'?structure='.$structure->id,
            ))
            ->values();
    }

    /**
     * @return Collection<int, SearchResult>
     */
    private function lessons(string $pattern, int $limit, Locale $locale): Collection
    {
        $lessons = Lesson::query()
            ->published()
            ->whereIn('organ_id', Organ::query()->published()->select('id'))
            ->with('organ')
            ->where(fn (Builder $query) => $this->translatedMatch($query
                ->where('title', 'like', $pattern)
                ->orWhere('description', 'like', $pattern), ['title', 'description'], $pattern, $locale))
            ->orderBy('title')
            ->limit($limit)
            ->get();

        TranslationPreloader::load($locale->value, $lessons);

        return $lessons
            ->map(static fn (Lesson $lesson): SearchResult => new SearchResult(
                type: SearchResult::TYPE_LESSON,
                title: (string) $lesson->translated('title', $locale->value),
                subtitle: self::line('content.lesson_subtitle', $locale, [
                    'organ' => (string) $lesson->organ->translated('name', $locale->value),
                    'minutes' => self::number($lesson->estimated_minutes, $locale),
                ]),
                href: '/lessons/'.$lesson->slug,
            ))
            ->values();
    }

    /**
     * @return Collection<int, SearchResult>
     */
    private function quizzes(string $pattern, int $limit, Locale $locale): Collection
    {
        $organs = Organ::query()
            ->published()
            ->whereIn('id', Question::query()->published()->select('organ_id'))
            ->where(fn (Builder $query) => $this->translatedMatch(
                $query->where('name', 'like', $pattern),
                ['name'],
                $pattern,
                $locale,
            ))
            ->orderBy('name')
            ->limit($limit)
            ->get();

        TranslationPreloader::load($locale->value, $organs);

        return $organs
            ->map(static fn (Organ $organ): SearchResult => new SearchResult(
                type: SearchResult::TYPE_QUIZ,
                title: self::line('content.quiz_title', $locale, ['organ' => (string) $organ->translated('name', $locale->value)]),
                subtitle: self::line('content.quiz_subtitle', $locale),
                href: '/quizzes/'.$organ->slug,
            ))
            ->values();
    }

    /**
     * Widen an OR-group to rows whose translation in `$locale` matches.
     *
     * A no-op for English, which is the base columns already searched.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $fields
     * @return Builder<TModel>
     */
    private function translatedMatch(Builder $query, array $fields, string $pattern, Locale $locale): Builder
    {
        if ($locale->isDefault()) {
            return $query;
        }

        return $query->orWhereHas('translations', static fn (Builder $translation): Builder => $translation
            ->where('locale', $locale->value)
            ->whereIn('field', $fields)
            ->where('value', 'like', $pattern));
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function line(string $key, Locale $locale, array $replace = []): string
    {
        $line = __($key, $replace, $locale->value);

        return is_string($line) ? $line : $key;
    }

    private static function number(int $value, Locale $locale): string
    {
        if ($locale->isDefault() || ! extension_loaded('intl')) {
            return (string) $value;
        }

        $formatted = Number::format($value, locale: $locale->intlTag());

        return is_string($formatted) ? $formatted : (string) $value;
    }
}
