<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Services\AI\BanglaText;
use App\Services\AI\Offline\TextMatcher;
use App\Services\AI\Phrasebook;
use Illuminate\Support\Collection;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Multiple-choice questions written from the anatomy database, no model needed.
 *
 * Five templates, each turning one curated fact into a question whose
 * distractors are the structure's own siblings — the parts a student actually
 * confuses it with, not throwaway nonsense:
 *
 *   function   → "Which part of the heart does this job: …?"   (names as options)
 *   job        → "What is the main job of the aorta?"          (functions as options)
 *   ta_term    → "Which structure has the Terminologia Anatomica name …?"
 *   location   → "Which part of the heart is found here: …?"
 *   membership → "Which of these is part of the heart?"        (other organs' parts as distractors)
 *
 * Deterministic per seed: the same seed, organ and structures always produce
 * the same questions in the same order with the same option positions, which
 * is what makes the output testable and a practice set reproducible.
 *
 * With `$withBangla` every question is also written in Bangla from the
 * translated rows and the Phrasebook's Bangla templates (handover 19), with the
 * options in the same order, so one stored answer key serves both languages.
 */
final class OfflineMcqGenerator
{
    private const DIFFICULTY = [
        'membership' => 1,
        'job' => 1,
        'function' => 2,
        'location' => 2,
        'ta_term' => 3,
    ];

    /** Whether the current run also writes Bangla; set by generate(). */
    private bool $bangla = false;

    public function __construct(private readonly TextMatcher $text) {}

    /**
     * @param  Collection<int, AnatomicalStructure>  $structures  this organ's published structures
     * @param  Collection<int, AnatomicalStructure>  $outsiders  published structures of other organs
     * @param  array<string, true>  $seenStems  normalised stems to avoid; updated in place
     * @return list<McqDraft>
     */
    public function generate(
        Organ $organ,
        Collection $structures,
        Collection $outsiders,
        ?AnatomicalStructure $focus,
        int $count,
        int $seed,
        array &$seenStems,
        McqValidator $validator,
        bool $withBangla = false,
    ): array {
        $this->bangla = $withBangla;
        $structures = $structures->values();

        if ($count < 1 || $structures->count() < 4) {
            // Three sibling distractors need four structures. Fewer, and every
            // question would pad with other organs' parts — which is the
            // membership template, not a real question about this organ.
            return [];
        }

        $random = new Randomizer(new Mt19937($seed));
        $candidates = $this->candidates($structures, $outsiders, $focus, $random);

        $drafts = [];
        $usedStructures = [];
        /** @var array<string, array{0: int, 1: McqDraft}> $monolingual */
        $monolingual = [];

        // Two passes: variety first (one question per structure), then allow
        // a second template on a structure already asked about.
        foreach ([true, false] as $distinctOnly) {
            foreach ($candidates as [$kind, $structure]) {
                if (count($drafts) >= $count) {
                    break 2;
                }

                $id = (int) $structure->getKey();

                if ($distinctOnly && isset($usedStructures[$id]) && ! $focus instanceof AnatomicalStructure) {
                    continue;
                }

                $draft = $this->build($kind, $structure, $organ, $structures, $outsiders, $random, $withBangla);

                if ($draft === null) {
                    continue;
                }

                $key = $validator->normalise($draft->stem);

                if (isset($seenStems[$key])) {
                    continue;
                }

                if ($withBangla && ! isset($draft->translations['bn'])) {
                    // A question half in English (another organ's parts not
                    // yet translated) is kept back, used only if nothing
                    // fully bilingual fills the set.
                    $monolingual[$key] ??= [$id, $draft];

                    continue;
                }

                $seenStems[$key] = true;
                $usedStructures[$id] = true;
                $drafts[] = $draft;
            }
        }

        foreach ($monolingual as $key => [$id, $draft]) {
            if (count($drafts) >= $count) {
                break;
            }

            if (! isset($seenStems[$key])) {
                $seenStems[$key] = true;
                $drafts[] = $draft;
            }
        }

        return $drafts;
    }

    /**
     * Every (template, structure) pair, shuffled — the focus structure's first.
     *
     * @param  Collection<int, AnatomicalStructure>  $structures
     * @param  Collection<int, AnatomicalStructure>  $outsiders
     * @return list<array{0: string, 1: AnatomicalStructure}>
     */
    private function candidates(Collection $structures, Collection $outsiders, ?AnatomicalStructure $focus, Randomizer $random): array
    {
        $kinds = array_keys(self::DIFFICULTY);

        if ($outsiders->count() < 3) {
            $kinds = array_values(array_diff($kinds, ['membership']));
        }

        $focused = [];
        $rest = [];

        foreach ($structures as $structure) {
            foreach ($kinds as $kind) {
                if ($focus instanceof AnatomicalStructure && (int) $structure->getKey() === (int) $focus->getKey()) {
                    $focused[] = [$kind, $structure];
                } else {
                    $rest[] = [$kind, $structure];
                }
            }
        }

        return [...$this->shuffled($focused, $random), ...$this->shuffled($rest, $random)];
    }

    /**
     * @param  Collection<int, AnatomicalStructure>  $siblings
     * @param  Collection<int, AnatomicalStructure>  $outsiders
     */
    private function build(
        string $kind,
        AnatomicalStructure $structure,
        Organ $organ,
        Collection $siblings,
        Collection $outsiders,
        Randomizer $random,
        bool $withBangla = false,
    ): ?McqDraft {
        $others = $siblings->reject(static fn (AnatomicalStructure $item): bool => (int) $item->getKey() === (int) $structure->getKey());

        // Every piece of text is carried as an [en, bn] pair, so the Bangla
        // question has the same options in the same order as the English one
        // and the answer key (an index) is shared by both.
        $name = $this->pair($structure, 'name');
        $organName = $this->pair($organ, 'name');
        $function = $this->sentencePair($structure, 'function', 180);
        $location = $this->sentencePair($structure, 'location', 160);
        $ta = is_string($structure->ta_term) ? trim($structure->ta_term) : '';

        [$stem, $correct, $distractors, $explanation] = match ($kind) {
            'function' => $function === null ? [null, null, [], null] : [
                $this->both('mcq.function', ['organ' => $organName, 'clue' => $this->redactPair($function, $name)]),
                $name,
                $this->names($others),
                $this->both('mcq.explain_fact', ['name' => $name, 'text' => $function]),
            ],
            'job' => $function === null ? [null, null, [], null] : [
                $this->both('mcq.job', ['name' => $name]),
                $function,
                $this->functions($others),
                $this->both('mcq.explain_fact', ['name' => $name, 'text' => $function]),
            ],
            'ta_term' => $ta === '' || mb_strtolower($ta) === mb_strtolower($name[0])
                ? [null, null, [], null]
                : [
                    $this->both('mcq.ta_term', ['ta' => [$ta, $ta]]),
                    $name,
                    $this->names($others),
                    $this->both('mcq.explain_ta', ['ta' => [$ta, $ta], 'name' => $name]),
                ],
            'location' => $location === null ? [null, null, [], null] : [
                $this->both('mcq.location', ['organ' => $organName, 'clue' => $this->redactPair($location, $name)]),
                $name,
                $this->names($others),
                $this->both('mcq.explain_location', ['name' => $name, 'text' => $location]),
            ],
            'membership' => [
                $this->both('mcq.membership', ['organ' => $organName]),
                $name,
                // Other organs' parts, minus any whose name collides with one
                // of this organ's (a "Cortex" in two organs is not a distractor).
                $this->names($outsiders->reject(fn (AnatomicalStructure $item): bool => $siblings->contains(
                    fn (AnatomicalStructure $sibling): bool => mb_strtolower($sibling->name) === mb_strtolower($item->name)
                ))),
                $this->both('mcq.explain_membership', ['name' => $name, 'organ' => $organName]),
            ],
            default => [null, null, [], null],
        };

        if (! is_array($stem) || ! is_array($correct) || ! is_array($explanation)) {
            return null;
        }

        $stem = array_map(static fn (string $text): string => str_ends_with($text, '?') ? $text : rtrim($text, '.।').'?', $stem);

        $pool = [];
        $seen = [mb_strtolower($correct[0]) => true];

        foreach ($distractors as $pair) {
            $key = mb_strtolower($pair[0]);

            if (trim($pair[0]) === '' || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $pool[] = $pair;
        }

        if (count($pool) < 3) {
            return null;
        }

        $chosen = array_slice($this->shuffled($pool, $random), 0, 3);
        $options = $this->shuffled([$correct, ...$chosen], $random);
        $correctIndex = (int) array_search($correct, $options, true);

        $translations = [];

        if ($withBangla) {
            $bnOptions = array_map(static fn (array $pair): string => $pair[1], $options);

            // Two parts with one Bangla name would make two identical options,
            // and an option with no Bangla yet would read as English.
            $allBangla = BanglaText::isBangla($stem[1])
                && array_filter($bnOptions, static fn (string $label): bool => ! BanglaText::isBangla($label)) === [];

            if ($allBangla && count(array_unique(array_map('mb_strtolower', $bnOptions))) === 4) {
                $translations['bn'] = ['stem' => $stem[1], 'options' => $bnOptions, 'explanation' => $explanation[1]];
            }
        }

        return new McqDraft(
            stem: $stem[0],
            options: array_map(static fn (array $pair): string => $pair[0], $options),
            correctIndex: $correctIndex,
            explanation: $explanation[0],
            structureId: (int) $structure->getKey(),
            difficulty: self::DIFFICULTY[$kind],
            kind: $kind,
            translations: $translations,
        );
    }

    /**
     * One phrase in both languages from paired parameters.
     *
     * @param  array<string, array{0: string, 1: string}>  $params
     * @return array{0: string, 1: string}
     */
    private function both(string $key, array $params): array
    {
        return [
            Phrasebook::text($key, 'en', array_map(static fn (array $pair): string => $pair[0], $params)),
            Phrasebook::text($key, 'bn', array_map(static fn (array $pair): string => $pair[1], $params)),
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function pair(Organ|AnatomicalStructure $model, string $field): array
    {
        $english = (string) $model->getAttribute($field);

        if (! $this->bangla) {
            return [$english, $english];
        }

        $bangla = $model->translated($field, 'bn');

        return [$english, is_string($bangla) && trim($bangla) !== '' ? $bangla : $english];
    }

    /**
     * The first sentence of a field in both languages, or null when blank.
     *
     * @return array{0: string, 1: string}|null
     */
    private function sentencePair(AnatomicalStructure $structure, string $field, int $length): ?array
    {
        [$english, $bangla] = $this->pair($structure, $field);

        if (! $this->filled($english)) {
            return null;
        }

        return [
            $this->text->firstSentence($english, $length),
            $this->text->firstSentence($this->filled($bangla) ? $bangla : $english, $length),
        ];
    }

    /**
     * Replace the structure's own name in a clue, so the stem does not give it away.
     *
     * @param  array{0: string, 1: string}  $text
     * @param  array{0: string, 1: string}  $name
     * @return array{0: string, 1: string}
     */
    private function redactPair(array $text, array $name): array
    {
        $english = preg_replace('/\b'.preg_quote($name[0], '/').'\b/iu', Phrasebook::text('mcq.redacted', 'en'), $text[0]) ?? $text[0];
        $bangla = str_replace($name[1], Phrasebook::text('mcq.redacted', 'bn'), $text[1]);

        return [rtrim($english, '.'), rtrim($bangla, '.।')];
    }

    /**
     * @param  Collection<int, AnatomicalStructure>  $structures
     * @return list<array{0: string, 1: string}>
     */
    private function names(Collection $structures): array
    {
        return $structures->map(fn (AnatomicalStructure $structure): array => $this->pair($structure, 'name'))->values()->all();
    }

    /**
     * @param  Collection<int, AnatomicalStructure>  $structures
     * @return list<array{0: string, 1: string}>
     */
    private function functions(Collection $structures): array
    {
        $functions = [];

        foreach ($structures as $structure) {
            $pair = $this->sentencePair($structure, 'function', 180);

            if ($pair !== null) {
                $functions[] = $pair;
            }
        }

        return $functions;
    }

    /**
     * @template T
     *
     * @param  list<T>  $items
     * @return list<T>
     */
    private function shuffled(array $items, Randomizer $random): array
    {
        return $items === [] ? [] : array_values($random->shuffleArray($items));
    }

    private function filled(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }
}
