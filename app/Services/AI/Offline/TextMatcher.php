<?php

declare(strict_types=1);

namespace App\Services\AI\Offline;

/**
 * The small amount of text handling the offline tutor needs: pick the words of
 * a question that carry meaning, cut reference text into readable sentences,
 * and score how well one matches the other.
 *
 * Deliberately lexical. With AI_PROVIDER=null there is no embedding model, and
 * NullProvider's vectors are a hash, so "similar" has to mean "shares the words
 * that matter". Crude stemming (a shared five-letter prefix) is enough for
 * "thicker" to find "thickness" and "pumps" to find "pumping".
 */
final class TextMatcher
{
    /**
     * Words that say nothing about the subject. Question words are here because
     * intent is read separately (OfflineTutorComposer::intentFor); counting
     * "where" as a keyword would rank every sentence containing it.
     */
    private const STOPWORDS = [
        'a', 'about', 'after', 'all', 'also', 'an', 'and', 'any', 'are', 'as', 'at', 'be', 'because',
        'been', 'before', 'being', 'between', 'both', 'but', 'by', 'can', 'could', 'did', 'do', 'does',
        'doing', 'during', 'each', 'explain', 'for', 'from', 'give', 'had', 'has', 'have', 'having',
        'hint', 'how', 'i', 'if', 'in', 'into', 'is', 'it', 'its', 'just', 'me', 'more', 'most', 'my',
        'no', 'not', 'of', 'on', 'one', 'or', 'other', 'our', 'out', 'over', 'please', 'so', 'some',
        'tell', 'than', 'that', 'the', 'their', 'them', 'then', 'there', 'these', 'they', 'thing',
        'this', 'those', 'through', 'to', 'too', 'under', 'up', 'very', 'was', 'we', 'were', 'what',
        'when', 'where', 'which', 'while', 'who', 'whom', 'why', 'will', 'with', 'would', 'you',
        'your', 'worth', 'knowing', 'something', 'part', 'structure', 'mean', 'means', 'really',
        // Bangla function words and question words (handover 19): intent is
        // read separately, and these carry nothing about the subject.
        'কী', 'কি', 'কেন', 'কোথায়', 'কীভাবে', 'কিভাবে', 'কোন', 'কোনো', 'কোনটি', 'কারা', 'কে',
        'এর', 'এটি', 'এটা', 'এই', 'ওই', 'সেই', 'তার', 'এবং', 'আর', 'বা', 'ও', 'করে', 'করেন', 'হয়',
        'থাকে', 'আছে', 'একটি', 'একটা', 'আমাকে', 'আমার', 'আমি', 'আপনি', 'আপনার', 'তুমি', 'তোমার',
        'বলুন', 'বলো', 'বলেন', 'সম্পর্কে', 'নিয়ে', 'দিয়ে', 'থেকে', 'জন্য', 'মধ্যে', 'সঙ্গে', 'সাথে',
        'অংশ', 'অংশটি', 'গঠন', 'ব্যাখ্যা', 'দিন', 'চাই', 'জানতে', 'একটু',
    ];

    /**
     * The meaningful words of $text, lower-cased and de-duplicated, in order.
     *
     * @return list<string>
     */
    public function keywords(string $text): array
    {
        // \p{M} keeps Bangla vowel signs (and the hasanta) inside their word.
        preg_match_all('/[\p{L}\p{M}\p{N}]+(?:[\'’-][\p{L}\p{M}\p{N}]+)*/u', mb_strtolower($text), $matches);

        $keywords = [];

        foreach ($matches[0] as $word) {
            $word = str_replace(['’', '\''], '', $word);

            if (mb_strlen($word) < (preg_match('/\p{Bengali}/u', $word) === 1 ? 2 : 3) || in_array($word, self::STOPWORDS, true) || in_array($word, $keywords, true)) {
                continue;
            }

            $keywords[] = $word;
        }

        return $keywords;
    }

    /**
     * How many of $keywords occur in $text, counting stems.
     *
     * @param  list<string>  $keywords
     */
    public function score(string $text, array $keywords): int
    {
        if ($keywords === []) {
            return 0;
        }

        $haystack = mb_strtolower($text);
        $hits = 0;

        foreach ($keywords as $keyword) {
            // Anchored at a word start, so "wall" does not match "swallow".
            if (preg_match('/(?<![\p{L}\p{M}\p{N}])'.preg_quote($this->stem($keyword), '/').'/u', $haystack) === 1) {
                $hits++;
            }
        }

        return $hits;
    }

    /**
     * How well one sentence answers a question, or 0 when it does not.
     *
     * Relevant means it names the selected structure outright, or shares the
     * question's own keywords — two of them when the question has two or more,
     * so one common word ("left", "blood") is not enough. Intent vocabulary
     * ("sits", "beneath" for a where-question) only ranks among sentences that
     * are already relevant; it never makes one relevant by itself.
     *
     * @param  list<string>  $keywords  the question's own words
     * @param  list<string>  $terms  intent vocabulary
     */
    public function relevance(string $sentence, array $keywords, array $terms = [], ?string $phrase = null): int
    {
        $hits = $this->score($sentence, $keywords);
        $named = $phrase !== null && $this->mentions($sentence, $phrase);

        if (! $named && ($keywords === [] || $hits < min(2, count($keywords)))) {
            return 0;
        }

        return $hits * 3 + ($named ? 2 : 0) + $this->score($sentence, $terms);
    }

    /**
     * Split a passage into sentences and score each, relevant ones only.
     *
     * Section-aware: the corpus is written as one section per structure
     * ("### Left Ventricle The left ventricle is…"), so every sentence in the
     * section whose opening sentence is *about* the phrase is about it too —
     * "Its wall is about three times thicker…" three sentences into the left
     * ventricle's section beats the same words in the right ventricle's.
     *
     * @param  list<string>  $keywords
     * @param  list<string>  $terms
     * @return array{sentences: list<string>, scores: array<int, int>, sections: array<int, int>}
     */
    public function scorePassage(string $text, array $keywords, array $terms = [], ?string $phrase = null): array
    {
        $phrase = $phrase === null ? null : $this->corePhrase($phrase);

        // `\b` does not see a Bangla word's edge, and a Bangla section opens
        // on the name with its case ending attached ("বাম নিলয়ের…"), so a
        // Bangla subject is matched as a plain prefix.
        $subjectPattern = $phrase === null || $phrase === ''
            ? null
            : '/^(?:the\s+)?'.preg_quote(mb_strtolower($phrase), '/').(preg_match('/\p{Bengali}/u', $phrase) === 1 ? '' : '\b').'/u';

        $sentences = [];
        $scores = [];
        $sectionOf = [];

        foreach ($this->sections($text) as $sectionIndex => $section) {
            $inSubject = $subjectPattern !== null
                && $section !== []
                && preg_match($subjectPattern, mb_strtolower($section[0])) === 1;

            foreach ($section as $sentence) {
                $index = count($sentences);
                $sentences[] = $sentence;
                $sectionOf[$index] = $sectionIndex;

                $score = $this->relevance($sentence, $keywords, $terms, $inSubject ? null : $phrase);

                if ($inSubject) {
                    // Named by its section, and ranked above passing mentions.
                    $score = ($score === 0 ? $this->score($sentence, $terms) : $score) + 4;
                }

                if ($score > 0) {
                    $scores[$index] = $score;
                }
            }
        }

        return ['sentences' => $sentences, 'scores' => $scores, 'sections' => $sectionOf];
    }

    /**
     * Pick the best $count sentences, in reading order, pulling in the previous
     * sentence when a pick opens with a pronoun ("It supplies…" needs to say
     * what "it" is). Duplicate sentences — chunks overlap — appear once.
     *
     * @param  list<string>  $sentences  in reading order
     * @param  array<int, int>  $scores  index => relevance, relevant ones only
     * @param  array<int, int>  $sectionOf  index => section; when given, every pick
     *                                      comes from the best sentence's section,
     *                                      so an excerpt never splices two topics
     * @return list<string>
     */
    public function pick(array $sentences, array $scores, int $count, array $sectionOf = []): array
    {
        if ($scores === []) {
            return [];
        }

        arsort($scores);
        $chosen = [];

        $section = null;

        foreach (array_keys($scores) as $index) {
            if ($chosen !== [] && count($chosen) >= max(1, $count)) {
                break;
            }

            if ($section !== null && ($sectionOf[$index] ?? $section) !== $section) {
                continue;
            }

            $section ??= $sectionOf[$index] ?? null;

            $chosen[$index] = true;

            // Walk back past pronoun-led sentences (at most two) to the one
            // that names what "it" is.
            for ($back = $index, $steps = 0; $back > 0 && $steps < 2; $back--, $steps++) {
                if (($sectionOf[$back - 1] ?? $section) !== $section || preg_match('/^(?:(?:It|Its|They|Their|This|These|Both|Each)\b|(?:এটি|এটা|এর|এগুলো|এরা|এদের|এখানে|দুটি|দুটোই)\s)/u', $sentences[$back]) !== 1) {
                    break;
                }

                $chosen[$back - 1] = true;
            }
        }

        ksort($chosen);
        $picked = [];

        foreach (array_keys($chosen) as $index) {
            if (! in_array($sentences[$index], $picked, true)) {
                $picked[] = $sentences[$index];
            }
        }

        return $picked;
    }

    /**
     * Whole-phrase containment, case-insensitive: "left ventricle" in a sentence.
     */
    public function mentions(string $text, string $phrase): bool
    {
        $phrase = mb_strtolower($this->corePhrase($phrase));

        return $phrase !== '' && str_contains(mb_strtolower($text), $phrase);
    }

    /**
     * Readable sentences from a knowledge chunk.
     *
     * Chunks are stored whitespace-collapsed, so Markdown headings run straight
     * into the paragraph after them ("### Right Lobe The right lobe is…"). A
     * heading is taken to be the longest run of capitalised words that is itself
     * followed by a capitalised word — the start of the next sentence — and is
     * turned into a boundary rather than glued onto the first sentence.
     *
     * @return list<string>
     */
    public function sentences(string $text): array
    {
        return array_merge(...$this->sections($text) ?: [[]]);
    }

    /**
     * Sentences grouped by the heading-delimited section they came from.
     *
     * @return list<list<string>>
     */
    public function sections(string $text): array
    {
        // First: the shortest heading (up to five words, any case) that is
        // followed by a word that typically opens a sentence — "## Blood
        // supply The heart…". Then: the longest capitalised run followed by
        // any capital — "### Common Bile Duct Bile flows…".
        $text = preg_replace(
            '/#{1,6}\s+[A-Z][\w\'’-]*(?:\s+[\w\'’&-]+){0,4}?\s+(?=(?:The|A|An|It|Its|In|Each|Every|This|These|Most|Both|About|When|Many|Your)\s)/u',
            "\n\n",
            $text,
        ) ?? $text;

        $text = preg_replace(
            '/#{1,6}\s+[A-Z][\w\'’-]*(?:\s+(?:[A-Z][\w\'’-]*|and|of|to|in|&))*\s+(?=[A-Z])/u',
            "\n\n",
            $text,
        ) ?? $text;

        // A Bangla heading has no capitals to find its end by, so the Bangla
        // guides close every heading on the English term in parentheses:
        // "### বাম নিলয় (Left ventricle) বাম নিলয় হলো…". The heading ends at
        // the first Latin parenthetical that Bangla text (or the end of the
        // chunk) follows.
        $text = preg_replace(
            '/#{1,6}\s+(?=[^#\n]{0,120}?\p{Bengali})[^#\n]{0,120}?\([A-Za-z][^()\n]{1,80}\)(?:\s+(?=[\p{Bengali}\-*])|\s*$)/u',
            "\n\n",
            $text,
        ) ?? $text;

        // Leftover heading markers start a section too; list bullets only
        // break the line.
        $text = preg_replace('/#{1,6}\s*/u', "\n\n", $text) ?? $text;
        $text = preg_replace('/(?:^|\s)[-*]\s+(?=\S)/u', "\n", $text) ?? $text;

        $sections = [];

        foreach (preg_split('/\n{2,}/u', $text) ?: [] as $block) {
            $section = [];

            foreach (preg_split('/\n/u', $block) ?: [] as $segment) {
                foreach (preg_split('/(?<=[.!?])\s+(?=[A-Z0-9*"“])|(?<=।)\s+/u', trim($segment)) ?: [] as $sentence) {
                    $sentence = trim(preg_replace('/\s+/u', ' ', $sentence) ?? $sentence);

                    // A bare heading or a fragment is not an excerpt anyone can use.
                    if (mb_strlen($sentence) >= 25 && mb_strlen($sentence) <= 400) {
                        $section[] = $sentence;
                    }
                }
            }

            if ($section !== []) {
                $sections[] = $section;
            }
        }

        return $sections;
    }

    /**
     * The first sentence of $text, for turning a long field into an option or
     * a bullet. Falls back to a word-boundary cut when there is no full stop.
     */
    public function firstSentence(string $text, int $maxLength = 200): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);

        if (preg_match('/^(.+?[.!?।])(?:\s|$)/u', $text, $match) === 1) {
            $text = $match[1];
        }

        if (mb_strlen($text) <= $maxLength) {
            return $text;
        }

        $cut = mb_substr($text, 0, $maxLength);
        $space = mb_strrpos($cut, ' ');

        return rtrim($space === false ? $cut : mb_substr($cut, 0, $space), ' ,;:—-').'…';
    }

    /**
     * Split prose into sentences on ., !, ? and the Bangla danda (।).
     *
     * @return list<string>
     */
    public function splitSentences(string $text): array
    {
        $parts = preg_split('/(?<=[.!?।])\s+/u', trim($text)) ?: [trim($text)];

        return array_values(array_filter(array_map('trim', $parts), static fn (string $part): bool => $part !== ''));
    }

    /**
     * Lower-case the first letter so a stored field reads inside a sentence:
     * "Pumps blood…" → "pumps blood…". Leaves acronyms and proper nouns alone.
     */
    public function lowerFirst(string $text): string
    {
        if (preg_match('/^[A-Z][a-z]/u', $text) !== 1) {
            return $text;
        }

        return mb_strtolower(mb_substr($text, 0, 1)).mb_substr($text, 1);
    }

    /**
     * A name without a Bangla gloss in parentheses: "কর্টেক্স (বৃক্কের
     * বহিঃস্তর)" is written "কর্টেক্স" where prose names it. English names
     * are returned as they are, trimmed.
     */
    private function corePhrase(string $phrase): string
    {
        $phrase = trim($phrase);

        if (preg_match('/\p{Bengali}/u', $phrase) !== 1) {
            return $phrase;
        }

        $core = trim((string) preg_replace('/\s*\([^()]*\)/u', '', $phrase));

        return $core === '' ? $phrase : $core;
    }

    private function stem(string $word): string
    {
        return mb_strlen($word) > 5 ? mb_substr($word, 0, 5) : $word;
    }
}
