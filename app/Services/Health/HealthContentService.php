<?php

declare(strict_types=1);

namespace App\Services\Health;

use App\Enums\HealthAgeBand;
use App\Enums\HealthTopicType;
use App\Enums\ReviewStatus;
use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
use App\Models\HealthStatement;
use App\Models\HealthTopic;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Models\RedFlag;
use App\Services\Anatomy\BodyStoryService;
use App\Support\I18n\Locale;
use App\Support\I18n\TranslationCatalog;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use InvalidArgumentException;

/**
 * The only read path for health content (handover 36).
 *
 * Visibility rules — enforced here, never in a template or a client:
 *
 * 1. **Review.** Only `approved` statements and red flags are returned. When
 *    `health.show_unreviewed` is on (env `HEALTH_SHOW_UNREVIEWED`; always
 *    off in production) hubs and red flags also include `draft` and
 *    `in_review` rows, each still carrying its `reviewStatus` so the UI can
 *    flag it. `retired` is never returned. `approvedStatements()` ignores
 *    the preview switch entirely: it feeds the tutor, which only ever sees
 *    approved content.
 * 2. **Age band.** A statement is shown when its band is `all` or equals the
 *    audience's band. `18_plus` never reaches a younger band, and an
 *    audience whose band is `all` (unknown age) sees only `all` statements.
 * 3. **Region.** A statement or red flag with `regions = null` applies
 *    everywhere; otherwise it is shown only to an audience whose region is in
 *    the list. An audience with no region sees only the `null` rows.
 * 4. **Fallback.** For each topic (in HealthTopicType order) a hub shows the
 *    statements of the most specific subject that has any visible: the
 *    structure, then the organ, then the organ's body system.
 * 5. **Emergency numbers.** Only a config entry with a human-filled
 *    `verified_at` yields a number; anything else yields no number and the
 *    generic "contact your local emergency services" text.
 *
 * Invariant 1: nothing here reads the request, session or signed-in user —
 * callers pass a HealthAudience and a locale. Hubs are cached per
 * organ + structure + audience + locale; HealthContentObserver bumps the
 * cache generation on any write.
 */
final class HealthContentService
{
    public const DISCLAIMER_KEY = 'health-admin.public.disclaimer';

    public const EMERGENCY_GENERIC_KEY = 'health-admin.public.emergency_generic';

    private const CACHE_SECONDS = 600;

    /**
     * @param  array<string, mixed>  $emergencyNumbers  config('health.emergency_numbers')
     */
    public function __construct(
        private readonly BodyStoryService $stories,
        private readonly HealthContentCache $cacheKeys,
        private readonly Repository $cache,
        private readonly TranslationCatalog $catalog,
        private readonly bool $showUnreviewed = false,
        private readonly array $emergencyNumbers = [],
    ) {}

    public function hubFor(Organ $o, ?AnatomicalStructure $s, HealthAudience $a, string $locale): HealthHub
    {
        if ($s !== null && $s->organ_id !== $o->id) {
            throw new InvalidArgumentException("Structure [{$s->id}] does not belong to organ [{$o->id}].");
        }

        $key = $this->cacheKeys->key(
            'hub',
            (string) $o->id,
            (string) ($s === null ? 0 : $s->id),
            $a->band->value,
            $a->region ?? '*',
            $locale,
            $this->showUnreviewed ? 'preview' : 'approved',
        );

        /** @var HealthHub $hub */
        $hub = $this->cache->remember($key, self::CACHE_SECONDS, fn (): HealthHub => $this->buildHub($o, $s, $a, $locale));

        return $hub;
    }

    /**
     * Approved statements for one subject and topic — no fallback, and no
     * drafts even in preview builds.
     *
     * @return Collection<int, HealthStatementView>
     */
    public function approvedStatements(Model $subject, HealthTopicType $t, HealthAudience $a, string $locale): Collection
    {
        return $this->topicsFor([$subject], $t, $a, [ReviewStatus::Approved], $locale)
            ->flatMap(static fn (HealthTopic $topic): EloquentCollection => $topic->statements)
            ->map(static fn (HealthStatement $st): HealthStatementView => HealthStatementView::fromModel($st, $locale))
            ->values()
            ->toBase();
    }

    /**
     * Red flags for a body system plus the general ones, or every red flag
     * when no system is given.
     *
     * @return Collection<int, RedFlagView>
     */
    public function redFlags(?BodySystem $system, ?string $region, string $locale): Collection
    {
        $region = HealthAudience::normaliseRegion($region);

        $query = RedFlag::query()
            ->whereIn('review_status', $this->statusValues())
            ->where(static function (Builder $q) use ($region): void {
                $q->whereNull('regions');

                if ($region !== null) {
                    $q->orWhereJsonContains('regions', $region);
                }
            });

        if ($system !== null) {
            $query->where(static fn (Builder $q): Builder => $q->whereNull('body_system_id')->orWhere('body_system_id', $system->id));
        }

        /** @var EloquentCollection<int, RedFlag> $flags */
        $flags = $query->orderBy('position')->orderBy('id')->with('source')->withTranslations($locale)->get();

        return $flags->map(static fn (RedFlag $f): RedFlagView => RedFlagView::fromModel($f, $locale))->values()->toBase();
    }

    /**
     * A region's emergency number, only when a human has verified it.
     *
     * `$locale` is an additive optional argument for the generic label; it
     * defaults to the application locale.
     */
    public function emergencyContact(?string $region, ?string $locale = null): EmergencyContact
    {
        $region = HealthAudience::normaliseRegion($region);
        $entry = $region === null ? null : ($this->emergencyNumbers[$region] ?? null);

        if (is_array($entry)
            && is_string($entry['number'] ?? null) && $entry['number'] !== ''
            && is_string($entry['verified_at'] ?? null) && $entry['verified_at'] !== ''
            && is_string($entry['verified_by'] ?? null) && $entry['verified_by'] !== '') {
            $label = is_string($entry['label'] ?? null) ? $entry['label'] : $this->genericLabel($locale);

            return new EmergencyContact($entry['number'], $label, true);
        }

        return new EmergencyContact(null, $this->genericLabel($locale), false);
    }

    private function buildHub(Organ $organ, ?AnatomicalStructure $structure, HealthAudience $audience, string $locale): HealthHub
    {
        $levels = array_values(array_filter([$structure, $organ, $organ->bodySystem]));

        $topics = $this->topicsFor($levels, null, $audience, $this->statuses(), $locale);

        $sections = [];

        foreach (HealthTopicType::cases() as $type) {
            foreach ($levels as $subject) {
                $statements = $topics
                    ->filter(static fn (HealthTopic $t): bool => $t->topic === $type
                        && $t->subject_type === HealthTopic::subjectTypeFor($subject)
                        && $t->subject_id === $subject->getKey())
                    ->flatMap(static fn (HealthTopic $t): EloquentCollection => $t->statements)
                    ->map(static fn (HealthStatement $st): HealthStatementView => HealthStatementView::fromModel($st, $locale))
                    ->values()
                    ->all();

                if ($statements !== []) {
                    $sections[] = new HealthHubSection($type, $statements);

                    break;
                }
            }
        }

        return new HealthHub(
            organ: $this->subjectSummary($organ, $locale),
            structure: $structure === null ? null : $this->subjectSummary($structure, $locale),
            sections: $sections,
            legacy: $this->legacy($organ, $locale),
            disclaimerKey: self::DISCLAIMER_KEY,
        );
    }

    /**
     * Topics of the given subjects (optionally one topic type), each with its
     * visible statements eager loaded in display order, sources and one
     * locale's translations included.
     *
     * @param  list<Model>  $subjects
     * @param  list<ReviewStatus>  $statuses
     * @return EloquentCollection<int, HealthTopic>
     */
    private function topicsFor(array $subjects, ?HealthTopicType $type, HealthAudience $audience, array $statuses, string $locale): EloquentCollection
    {
        return HealthTopic::query()
            ->where(static function (Builder $q) use ($subjects): void {
                foreach ($subjects as $subject) {
                    $q->orWhere(static fn (Builder $one): Builder => $one->forSubject($subject));
                }
            })
            ->when($type !== null, static fn (Builder $q): Builder => $q->where('topic', $type?->value))
            ->with(['statements' => function (Relation $relation) use ($audience, $statuses, $locale): void {
                /** @var Builder<HealthStatement> $query */
                $query = $relation->getQuery();
                $this->visible($query, $audience->band, $audience->region, $statuses)
                    ->orderBy('position')
                    ->orderBy('id')
                    ->with('source')
                    ->withTranslations($locale);
            }])
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }

    /**
     * @template TModel of HealthStatement
     *
     * @param  Builder<TModel>  $query
     * @param  list<ReviewStatus>  $statuses
     * @return Builder<TModel>
     */
    private function visible(Builder $query, HealthAgeBand $band, ?string $region, array $statuses): Builder
    {
        return $query
            ->whereIn('review_status', array_map(static fn (ReviewStatus $s): string => $s->value, $statuses))
            ->whereIn('age_band', array_map(static fn (HealthAgeBand $b): string => $b->value, $band->visibleBands()))
            ->where(static function (Builder $q) use ($region): void {
                $q->whereNull('regions');

                if ($region !== null) {
                    $q->orWhereJsonContains('regions', $region);
                }
            });
    }

    /**
     * @return list<ReviewStatus>
     */
    private function statuses(): array
    {
        return $this->showUnreviewed
            ? [ReviewStatus::Approved, ...ReviewStatus::previewable()]
            : [ReviewStatus::Approved];
    }

    /**
     * @return list<string>
     */
    private function statusValues(): array
    {
        return array_map(static fn (ReviewStatus $s): string => $s->value, $this->statuses());
    }

    /**
     * @return array{id: int, slug: string, name: string}
     */
    private function subjectSummary(Organ|AnatomicalStructure $subject, string $locale): array
    {
        $name = $subject->translated('name', $locale);

        return [
            'id' => $subject->id,
            'slug' => $subject->slug,
            'name' => is_string($name) ? $name : $subject->name,
        ];
    }

    /**
     * The pre-existing story and conditions, each labelled with its review
     * status. Stories have no review column, so they are always `unreviewed`.
     *
     * @return array{story: array<string, mixed>|null, conditions: list<array<string, mixed>>}
     */
    private function legacy(Organ $organ, string $locale): array
    {
        $body = $this->stories->forOrgan($organ, $locale);

        return [
            'story' => $body->story === null ? null : $this->storyArray($body->story, $locale),
            'conditions' => $body->conditions
                ->map(fn (OrganCondition $c): array => $this->conditionArray($c, $locale))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function storyArray(OrganStory $story, string $locale): array
    {
        return [
            'howItWorks' => $story->translated('how_it_works', $locale),
            'needs' => $story->translated('needs', $locale),
            'harms' => $story->translated('harms', $locale),
            'communication' => $story->translated('communication', $locale),
            'narration' => $story->translated('narration', $locale),
            'dailyNumbers' => $story->translated('daily_numbers', $locale),
            'reviewStatus' => ReviewStatus::Unreviewed->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function conditionArray(OrganCondition $condition, string $locale): array
    {
        return [
            'id' => $condition->id,
            'slug' => $condition->slug,
            'name' => $condition->translated('name', $locale),
            'category' => $condition->category->value,
            'summary' => $condition->translated('summary', $locale),
            'causes' => $condition->translated('causes', $locale),
            'signs' => $condition->translated('signs', $locale),
            'prevention' => $condition->translated('prevention', $locale),
            'mechanism' => $condition->translated('mechanism', $locale),
            'diagnosisOverview' => $condition->translated('diagnosis_overview', $locale),
            'treatmentCategories' => $condition->translated('treatment_categories', $locale),
            'seekHelp' => $condition->translated('seek_help', $locale),
            'reviewStatus' => ($condition->review_status ?? ReviewStatus::Unreviewed)->value,
        ];
    }

    private function genericLabel(?string $locale): string
    {
        $resolved = Locale::fromLoose($locale ?? App::getLocale()) ?? Locale::default();

        return $this->catalog->get(self::EMERGENCY_GENERIC_KEY, $resolved)
            ?? 'Contact your local emergency services.';
    }
}
