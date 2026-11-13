<?php

declare(strict_types=1);

namespace App\Services\Assessment;

use App\Models\Question;
use App\Support\I18n\Locale;
use Illuminate\Support\Str;
use Normalizer;

/**
 * Grade a free-text answer against the rubric in `questions.metadata`.
 *
 * The rubric is authored, not inferred:
 *
 *     'rubric' => [
 *         'accepted' => ['left ventricle', 'ventriculus sinister'],  // any one
 *         'required' => ['ventricle'],                               // all of them
 *     ]
 *
 * ---------------------------------------------------------------------------
 * SEAM — AI grading (Handover 08's service)
 * ---------------------------------------------------------------------------
 * docs/handovers/07-assessment-engine.md describes short answers as graded by
 * calling Handover 08's tutor service against this rubric. That call is not
 * made here, and the reason is a boundary rather than an omission:
 * `AITutorService` exposes exactly one public method, `respond()`, which
 * returns prose for a student to read — it has no grading entry point, and its
 * own docblock says so ("It decides nothing about correctness"). Adding one
 * would mean editing the AI lane's service and writing an AI lane prompt, both
 * of which this lane is explicitly forbidden from doing
 * (docs/engineering.md §7, §8 rule 4).
 *
 * So this grades deterministically from the authored rubric, which is enough
 * for every seeded short-answer question, and the AI verdict slots in here as
 * a fallback for answers the rubric does not match — one method, one caller,
 * no other file changed. Whatever grades it, the verdict is persisted as a
 * normal attempt and the student never sees the rubric: `metadata` is not
 * serialised by any Resource in this lane.
 *
 * ---------------------------------------------------------------------------
 * Bangla (handover 19, contract C3)
 * ---------------------------------------------------------------------------
 * A Bangla rubric sits beside the English one, in the same shape:
 *
 *     'rubric'    => ['accepted' => ['left ventricle']],
 *     'rubric_bn' => ['accepted' => ['বাম নিলয়']],
 *
 * The answer's locale is the locale it was given in (AttemptData::$locale) or,
 * when the caller does not know it — an exam graded at submit — the script the
 * answer is written in. A Bangla answer is graded against `rubric_bn`, falling
 * back to `rubric` when no Bangla rubric exists. The English rubric is always
 * tried too: an English anatomical term is a right answer in either language,
 * and a Bangla-speaking student typing "aorta" knows the aorta.
 *
 * Bangla text is normalised without transliteration (Str::ascii would erase
 * it): Unicode NFC, zero-width joiners dropped, punctuation — the danda
 * included — turned into spaces, vowel signs kept.
 */
final class ShortAnswerGrader
{
    /**
     * Un-gradeable is *not* correct.
     *
     * A question with no rubric is a content bug, and defaulting it to "right"
     * would hand every student a free mark for typing anything at all.
     *
     * @param  string|null  $locale  the locale the answer was given in; null to
     *                               infer it from the answer's script
     */
    public function grade(Question $question, string $answer, ?string $locale = null): bool
    {
        $normalised = self::normalise($answer);

        if ($normalised === '') {
            return false;
        }

        foreach (self::rubricsToTry($question, $answer, $locale) as $rubric) {
            if (self::passes($rubric, $normalised)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The rubric a locale is graded (and labelled) against: its own
     * `metadata.rubric_<locale>` when one is authored, else the English one.
     *
     * @return array<mixed>|null
     */
    public static function rubricFor(Question $question, string $locale): ?array
    {
        $metadata = $question->metadata ?? [];
        $resolved = Locale::fromLoose($locale) ?? Locale::default();

        if (! $resolved->isDefault()) {
            $own = $metadata['rubric_'.$resolved->value] ?? null;

            if (is_array($own) && (self::phrases($own, 'accepted') !== [] || self::phrases($own, 'required') !== [])) {
                return $own;
            }
        }

        $english = $metadata['rubric'] ?? null;

        return is_array($english) ? $english : null;
    }

    /**
     * @return list<array<mixed>>
     */
    private static function rubricsToTry(Question $question, string $answer, ?string $locale): array
    {
        $answerLocale = self::isBangla($answer) ? Locale::Bn : (Locale::fromLoose($locale) ?? Locale::default());

        $rubrics = [];
        $own = self::rubricFor($question, $answerLocale->value);

        if ($own !== null) {
            $rubrics[] = $own;
        }

        $english = $question->metadata['rubric'] ?? null;

        if (is_array($english) && $english !== $own) {
            $rubrics[] = $english;
        }

        return $rubrics;
    }

    /**
     * @param  array<mixed>  $rubric
     */
    private static function passes(array $rubric, string $normalised): bool
    {
        $accepted = self::phrases($rubric, 'accepted');
        $required = self::phrases($rubric, 'required');

        if ($accepted === [] && $required === []) {
            return false;
        }

        foreach ($required as $phrase) {
            if (! str_contains($normalised, $phrase)) {
                return false;
            }
        }

        if ($accepted === []) {
            return true;
        }

        foreach ($accepted as $phrase) {
            if (str_contains($normalised, $phrase)) {
                return true;
            }
        }

        return false;
    }

    private static function isBangla(string $value): bool
    {
        return preg_match('/\p{Bengali}/u', $value) === 1;
    }

    /**
     * Case, accents and punctuation are not anatomy.
     *
     * A 14-year-old typing "left ventricle." or "Ventriculus Sinister" knows
     * the answer, and marking that wrong teaches transcription rather than the
     * subject (PRD §12 "explanation after answer" assumes the grade was fair).
     */
    private static function normalise(string $value): string
    {
        if (self::isBangla($value)) {
            return self::normaliseBangla($value);
        }

        $ascii = Str::ascii($value);
        $lowered = Str::lower($ascii);
        $punctuationStripped = preg_replace('/[^a-z0-9 ]+/', ' ', $lowered) ?? '';

        return trim((string) preg_replace('/\s+/', ' ', $punctuationStripped));
    }

    private static function normaliseBangla(string $value): string
    {
        if (class_exists(Normalizer::class)) {
            $composed = Normalizer::normalize($value, Normalizer::FORM_C);
            $value = is_string($composed) ? $composed : $value;
        }

        // ZWNJ / ZWJ change how a conjunct is drawn, not what the word is.
        $value = str_replace(["\u{200C}", "\u{200D}"], '', $value);
        $lowered = mb_strtolower($value);
        $punctuationStripped = preg_replace('/[^\p{L}\p{M}\p{N} ]+/u', ' ', $lowered) ?? '';

        return trim((string) preg_replace('/\s+/u', ' ', $punctuationStripped));
    }

    /**
     * @param  array<mixed>  $rubric
     * @return list<string>
     */
    private static function phrases(array $rubric, string $key): array
    {
        $values = $rubric[$key] ?? [];

        if (! is_array($values)) {
            return [];
        }

        $normalised = [];

        foreach ($values as $value) {
            if (! is_string($value)) {
                continue;
            }

            $phrase = self::normalise($value);

            if ($phrase !== '') {
                $normalised[] = $phrase;
            }
        }

        return $normalised;
    }
}
