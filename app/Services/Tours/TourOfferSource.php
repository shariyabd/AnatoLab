<?php

declare(strict_types=1);

namespace App\Services\Tours;

use App\Enums\OrganStatus;
use App\Models\Organ;
use App\Models\Tour;
use App\Services\Demo\Offers\ShowMeOffer;
use App\Services\Demo\Offers\ShowMeOfferSource;
use App\Services\Demo\ShowMeQuery;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Offers a guided tour for the tutor's free text (handover 31): "Let's
 * explore the heart in five minutes" → "Open: The heart in five minutes".
 *
 * Deterministic and offline; it never asks a language model. Runs before
 * handover 30's pathway source (priority 10 < 100), so a tour request is
 * offered as a tour. The offer is a link the student must click.
 *
 * A request matches when it carries a tour trigger and names (or is asked
 * on) an organ with a published tour, or when it contains one of a tour's
 * alias phrases.
 */
final class TourOfferSource implements ShowMeOfferSource
{
    public const PRIORITY = 10;

    /** Tour triggers, tested in every locale whatever the page language. */
    private const TRIGGERS = [
        '/\btour\b/u',
        '/explore (the )?\w+ in (five|5|\d+) minutes?/u',
        '/guide me (through|around)/u',
        '/ট্যুর/u',
        '/ঘুরে দেখ/u',
        '/পাঁচ মিনিটে/u',
    ];

    public function priority(): int
    {
        return self::PRIORITY;
    }

    public function offer(ShowMeQuery $query): ?ShowMeOffer
    {
        $text = self::normalise($query->text);

        if ($text === '') {
            return null;
        }

        $tours = $this->publishedTours($query->locale);

        if ($tours->isEmpty()) {
            return null;
        }

        $tour = self::isTourRequest($text)
            ? self::byOrgan($tours, $text, $query->organ)
            : null;

        $tour ??= self::byAlias($tours, $text);

        if (! $tour instanceof Tour) {
            return null;
        }

        $title = $tour->translated('title', $query->locale);

        return new ShowMeOffer(
            kind: ShowMeOffer::KIND_LINK,
            title: is_string($title) && $title !== '' ? $title : $tour->title,
            pathwaySlug: null,
            href: route('tours.show', $tour->slug, false),
            matchedBy: 'tour',
        );
    }

    private static function isTourRequest(string $text): bool
    {
        foreach (self::TRIGGERS as $pattern) {
            if (preg_match($pattern, $text) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * A tour on an organ the text names (en or bn), else on the organ on stage.
     *
     * @param  Collection<int, Tour>  $tours
     */
    private static function byOrgan(Collection $tours, string $text, ?Organ $stage): ?Tour
    {
        foreach ($tours as $tour) {
            foreach (['en', 'bn'] as $locale) {
                $name = self::normalise((string) ($tour->organ->translated('name', $locale) ?? ''));

                if ($name !== '' && str_contains($text, $name)) {
                    return $tour;
                }
            }
        }

        if ($stage === null) {
            return null;
        }

        return $tours->first(static fn (Tour $tour): bool => (int) $tour->organ_id === (int) $stage->id);
    }

    /**
     * The tour with the longest alias phrase contained in the text.
     *
     * @param  Collection<int, Tour>  $tours
     */
    private static function byAlias(Collection $tours, string $text): ?Tour
    {
        $best = null;
        $bestLength = 0;

        foreach ($tours as $tour) {
            foreach ($tour->aliases ?? [] as $phrases) {
                foreach ($phrases as $phrase) {
                    $phrase = self::normalise($phrase);
                    $length = mb_strlen($phrase);

                    if ($phrase !== '' && $length > $bestLength && str_contains($text, $phrase)) {
                        $best = $tour;
                        $bestLength = $length;
                    }
                }
            }
        }

        return $best;
    }

    /**
     * @return Collection<int, Tour>
     */
    private function publishedTours(string $locale): Collection
    {
        $tours = Tour::query()
            ->published()
            ->whereHas('organ', static fn (Builder $organ): Builder => $organ->where('status', OrganStatus::Published))
            ->with('organ')
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        TranslationPreloader::load($locale, $tours);
        TranslationPreloader::load('bn', $tours->map(static fn (Tour $tour): Organ => $tour->organ));

        return $tours;
    }

    /** Lower-case, punctuation stripped (Bangla letters and marks kept), whitespace collapsed. */
    private static function normalise(string $text): string
    {
        $text = mb_strtolower($text);
        $text = (string) preg_replace('/[^\p{L}\p{M}\p{N}\s]+/u', ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
