<?php

declare(strict_types=1);

namespace App\Services\Demo;

use App\Models\AnatomyPathway;
use App\Models\Organ;
use App\Services\Anatomy\AnatomyGraphService;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Database\Eloquent\Collection;

/**
 * Finds the published pathway a student's words name (handover 30).
 *
 * Deterministic, with no model: this is what makes "Show me how oxygenated
 * blood travels" work with AI_PROVIDER=null.
 *
 * 1. Phrase pass: every alias (in the locale and in English) and the name (in
 *    the locale and in English) is tested as a substring of the normalised
 *    text; the longest phrase that matches wins.
 * 2. Keyword pass, only when no phrase matched: query tokens (stop words
 *    removed) that equal a phrase token, or share a prefix of
 *    KEYWORD_PREFIX characters with one, are counted; MIN_KEYWORDS needed.
 *
 * Pathways not demonstrable on the stage organ are never candidates. Ties go
 * to more on-stage steps, then to the slug in ascending order.
 */
final class PathwayMatcher
{
    public const KEYWORD_PREFIX = 5;

    public const MIN_KEYWORDS = 2;

    /** Words that say nothing about which pathway is meant. */
    private const STOP_WORDS = [
        // English
        'a', 'an', 'the', 'of', 'to', 'in', 'into', 'on', 'at', 'by', 'for', 'from', 'with', 'through',
        'and', 'or', 'is', 'are', 'was', 'be', 'it', 'its', 'this', 'that', 'my', 'me', 'i', 'you', 'your',
        'how', 'what', 'where', 'why', 'when', 'which', 'who', 'does', 'do', 'did', 'can', 'could', 'please',
        'show', 'demonstrate', 'walk', 'take', 'trace', 'path', 'taken', 'go', 'goes', 'travel', 'travels',
        'move', 'moves', 'flow', 'flows', 'tell', 'about', 'explain', 'whole', 'all', 'way',
        // Bangla
        'আমাকে', 'আমার', 'কীভাবে', 'কিভাবে', 'কী', 'কি', 'কোথায়', 'কেন', 'এবং', 'ও', 'এর', 'থেকে',
        'দিয়ে', 'দিয়ে', 'যায়', 'যায়', 'দেখাও', 'দেখান', 'দেখিয়ে', 'দাও', 'দেখাতে', 'পারো', 'একটু',
        'প্রবাহিত', 'হয়', 'হয়', 'করে', 'পথ', 'টা', 'টি',
    ];

    public function __construct(private readonly AnatomyGraphService $graph) {}

    public function match(string $text, string $locale, Organ $stage): ?PathwayMatch
    {
        $normalised = ShowMeText::normalise($text);

        if ($normalised === '') {
            return null;
        }

        $candidates = $this->candidates($locale, $stage);

        return $this->phrasePass($normalised, $candidates) ?? $this->keywordPass($normalised, $candidates);
    }

    /**
     * Demonstrable published pathways with their normalised phrases.
     *
     * @return list<array{slug: string, name: string, onStage: int, phrases: list<string>}>
     */
    private function candidates(string $locale, Organ $stage): array
    {
        /** @var Collection<int, AnatomyPathway> $pathways */
        $pathways = AnatomyPathway::query()->published()->orderBy('slug')->get();

        TranslationPreloader::load($locale, $pathways);

        $candidates = [];

        foreach ($pathways as $pathway) {
            $data = $this->graph->pathway($pathway->slug, $locale);

            if ($data === null || ! DemonstrationScriptBuilder::isDemonstrable($data, $stage)) {
                continue;
            }

            $aliases = $pathway->aliases ?? [];
            $phrases = [
                ...($aliases[$locale] ?? []),
                ...($aliases['en'] ?? []),
                (string) $pathway->translated('name', $locale),
                (string) $pathway->translated('name', 'en'),
            ];

            $normalised = [];

            foreach ($phrases as $phrase) {
                $phrase = ShowMeText::normalise($phrase);

                if ($phrase !== '') {
                    $normalised[$phrase] = true;
                }
            }

            $candidates[] = [
                'slug' => $pathway->slug,
                'name' => $data->name,
                'onStage' => DemonstrationScriptBuilder::onStageStepCount($data, $stage),
                'phrases' => array_keys($normalised),
            ];
        }

        return $candidates;
    }

    /**
     * @param  list<array{slug: string, name: string, onStage: int, phrases: list<string>}>  $candidates
     */
    private function phrasePass(string $text, array $candidates): ?PathwayMatch
    {
        $scored = [];

        foreach ($candidates as $candidate) {
            $length = 0;

            foreach ($candidate['phrases'] as $phrase) {
                if (str_contains($text, $phrase)) {
                    $length = max($length, mb_strlen($phrase));
                }
            }

            if ($length > 0) {
                $scored[] = ['score' => $length, 'candidate' => $candidate];
            }
        }

        return self::best($scored, 'alias');
    }

    /**
     * @param  list<array{slug: string, name: string, onStage: int, phrases: list<string>}>  $candidates
     */
    private function keywordPass(string $text, array $candidates): ?PathwayMatch
    {
        $stop = array_flip(array_map(ShowMeText::normalise(...), self::STOP_WORDS));
        $query = array_values(array_unique(array_filter(
            explode(' ', $text),
            static fn (string $token): bool => $token !== '' && ! isset($stop[$token]),
        )));

        if (count($query) < self::MIN_KEYWORDS) {
            return null;
        }

        $scored = [];

        foreach ($candidates as $candidate) {
            $vocabulary = [];

            foreach ($candidate['phrases'] as $phrase) {
                foreach (explode(' ', $phrase) as $token) {
                    if ($token !== '' && ! isset($stop[$token])) {
                        $vocabulary[$token] = true;
                    }
                }
            }

            $count = 0;

            foreach ($query as $token) {
                foreach (array_keys($vocabulary) as $word) {
                    if (self::sameWord($token, (string) $word)) {
                        $count++;

                        break;
                    }
                }
            }

            if ($count >= self::MIN_KEYWORDS) {
                $scored[] = ['score' => $count, 'candidate' => $candidate];
            }
        }

        return self::best($scored, 'keyword');
    }

    private static function sameWord(string $a, string $b): bool
    {
        if ($a === $b) {
            return true;
        }

        return mb_strlen($a) >= self::KEYWORD_PREFIX
            && mb_strlen($b) >= self::KEYWORD_PREFIX
            && mb_substr($a, 0, self::KEYWORD_PREFIX) === mb_substr($b, 0, self::KEYWORD_PREFIX);
    }

    /**
     * The highest score wins; ties go to more on-stage steps, then the slug.
     *
     * @param  list<array{score: int, candidate: array{slug: string, name: string, onStage: int, phrases: list<string>}}>  $scored
     */
    private static function best(array $scored, string $matchedBy): ?PathwayMatch
    {
        usort($scored, static fn (array $a, array $b): int => [$b['score'], $b['candidate']['onStage'], $a['candidate']['slug']]
            <=> [$a['score'], $a['candidate']['onStage'], $b['candidate']['slug']]);

        return $scored === [] ? null : self::result($scored[0]['candidate'], $matchedBy);
    }

    /**
     * @param  array{slug: string, name: string, onStage: int, phrases: list<string>}  $candidate
     */
    private static function result(array $candidate, string $matchedBy): PathwayMatch
    {
        return new PathwayMatch(
            pathwaySlug: $candidate['slug'],
            name: $candidate['name'],
            matchedBy: $matchedBy,
            onStageSteps: $candidate['onStage'],
        );
    }
}
