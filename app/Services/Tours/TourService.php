<?php

declare(strict_types=1);

namespace App\Services\Tours;

use App\Enums\OrganStatus;
use App\Models\Organ;
use App\Models\Tour;
use App\Models\TourStop;
use App\Models\User;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Reading tours (handover 31): the published list and one tour for one
 * student, composed stop by stop.
 *
 * Takes the student and the locale as arguments (invariant 1). Availability
 * depends on the student (their learning mode and health audience), so even
 * the list is composed for someone: a summary's time and stop count cover
 * only the stops that student will actually see.
 */
final class TourService
{
    public function __construct(
        private readonly TourStopComposer $composer,
        private readonly TourProgressService $progress,
    ) {}

    /**
     * Published tours on published organs, optionally for one organ.
     *
     * @return Collection<int, TourView>
     */
    public function published(User $user, ?Organ $organ, string $locale): Collection
    {
        $tours = self::publishedQuery()
            ->when($organ !== null, static fn (Builder $query): Builder => $query->where('organ_id', $organ?->id))
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        TranslationPreloader::load($locale, $tours);

        return $tours
            ->map(fn (Tour $tour): TourView => $this->summarise($this->compose($user, $tour, $locale), $tour, $locale))
            ->values()
            ->toBase();
    }

    /** A published tour on a published organ, or null. */
    public function find(string $slug): ?Tour
    {
        return self::publishedQuery()->where('slug', $slug)->first();
    }

    public function view(User $user, Tour $tour, string $locale): TourView
    {
        $stops = $this->compose($user, $tour, $locale);
        $summary = $this->summarise($stops, $tour, $locale);
        $row = $this->progress->find($user, $tour);

        return new TourView(
            slug: $summary->slug,
            title: $summary->title,
            summary: $summary->summary,
            organSlug: $summary->organSlug,
            estimatedSeconds: $summary->estimatedSeconds,
            stopCount: $summary->stopCount,
            stops: $stops,
            progress: $row === null ? TourProgressView::none() : TourProgressView::fromModel($row),
        );
    }

    /**
     * @return list<TourStopView>
     */
    private function compose(User $user, Tour $tour, string $locale): array
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, TourStop> $stops */
        $stops = $tour->stops()->with('pathway')->get();
        TranslationPreloader::load($locale, $stops);

        $views = [];

        foreach ($stops as $stop) {
            $stop->setRelation('tour', $tour);
            $views[] = $this->composer->compose($user, $stop, $tour->organ, $locale);
        }

        return $views;
    }

    /**
     * @param  list<TourStopView>  $stops
     */
    private function summarise(array $stops, Tour $tour, string $locale): TourView
    {
        $available = array_values(array_filter($stops, static fn (TourStopView $stop): bool => $stop->available));
        $title = $tour->translated('title', $locale);
        $summary = $tour->translated('summary', $locale);

        return new TourView(
            slug: $tour->slug,
            title: is_string($title) && $title !== '' ? $title : $tour->title,
            summary: is_string($summary) && $summary !== '' ? $summary : null,
            organSlug: $tour->organ->slug,
            estimatedSeconds: array_sum(array_map(static fn (TourStopView $stop): int => $stop->estimatedSeconds, $available)),
            stopCount: count($available),
        );
    }

    /**
     * @return Builder<Tour>
     */
    private static function publishedQuery(): Builder
    {
        return Tour::query()
            ->published()
            ->whereHas('organ', static fn (Builder $organ): Builder => $organ->where('status', OrganStatus::Published))
            ->with('organ');
    }
}
