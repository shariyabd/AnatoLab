<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

use App\Contracts\LearningContext;
use App\Services\AI\AIResponseValidator;
use App\Services\AI\BanglaText;

/**
 * The hard gate between a model's JSON and the question bank.
 *
 * A model asked for "four options, one correct" will, some of the time, return
 * three options, two correct ones, a duplicate, an answer spelled out in the
 * stem, or prose instead of JSON. Every one of those is a question a student
 * could not answer fairly, so each is rejected outright rather than repaired —
 * a repaired question is one nobody wrote.
 *
 * Accepted item shapes (the prompt asks for the first):
 *   {"stem": "...", "options": ["..", "..", "..", ".."], "correct_index": 0, "explanation": "..", "structure": ".."}
 *   {"question": "...", "options": [{"label": "..", "correct": true}, ...], ...}
 */
final class McqValidator
{
    public function __construct(private readonly AIResponseValidator $safety) {}

    /**
     * Pull the item list out of a model reply: bare JSON, fenced JSON, or JSON
     * surrounded by a sentence of chatter.
     *
     * @return list<mixed>
     */
    public function itemsFrom(string $content): array
    {
        $content = trim($content);
        $start = strpos($content, '{');
        $end = strrpos($content, '}');

        $candidates = [$content];

        if ($start !== false && $end !== false && $end > $start) {
            $candidates[] = substr($content, $start, $end - $start + 1);
        }

        $arrayStart = strpos($content, '[');
        $arrayEnd = strrpos($content, ']');

        if ($arrayStart !== false && $arrayEnd !== false && $arrayEnd > $arrayStart) {
            $candidates[] = substr($content, $arrayStart, $arrayEnd - $arrayStart + 1);
        }

        foreach ($candidates as $candidate) {
            $decoded = json_decode($candidate, true);

            if (is_array($decoded) && is_array($decoded['questions'] ?? null)) {
                return array_values($decoded['questions']);
            }

            if (is_array($decoded) && array_is_list($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    /**
     * @param  array<string, int>  $structureIds  lower-cased structure name => id, this organ only
     * @param  array<string, true>  $seenStems  normalised stems already accepted or in the bank;
     *                                          updated when this item is accepted
     */
    public function validate(
        mixed $item,
        array $structureIds,
        array &$seenStems,
        LearningContext $context,
        int $difficulty = 2,
        bool $requireBangla = false,
    ): ?McqDraft {
        if (! is_array($item)) {
            return null;
        }

        $stem = $item['stem'] ?? $item['question'] ?? null;

        if (! is_string($stem)) {
            return null;
        }

        $stem = $this->clean($stem);
        $length = mb_strlen($stem);

        if ($length < (int) config('ai.agents.quizmaster.min_stem_length', 12)
            || $length > (int) config('ai.agents.quizmaster.max_stem_length', 300)) {
            return null;
        }

        [$options, $correctIndex] = $this->optionsFrom($item);

        if ($options === null || $correctIndex === null) {
            return null;
        }

        // A stem that spells out the right option is not a question.
        if (mb_strlen($options[$correctIndex]) >= 4 && str_contains(mb_strtolower($stem), mb_strtolower($options[$correctIndex]))) {
            return null;
        }

        $key = $this->normalise($stem);

        if (isset($seenStems[$key])) {
            return null;
        }

        $explanation = is_string($item['explanation'] ?? null) ? $this->clean($item['explanation']) : '';

        // The same clinical-framing backstop the tutor's answers pass through.
        foreach ([$stem, $explanation, ...$options] as $text) {
            if ($text !== '' && $this->safety->validate($text, $context)->replaced) {
                return null;
            }
        }

        $structureName = is_string($item['structure'] ?? null) ? mb_strtolower(trim($item['structure'])) : '';

        $translations = [];

        if ($requireBangla) {
            // A Bangla reader asked for these: an item without a sound Bangla
            // version is dropped like any other invalid item, and the batch
            // is topped up from the bilingual templates instead.
            $bangla = $this->banglaFrom($item, $correctIndex, $context);

            if ($bangla === null) {
                return null;
            }

            $translations['bn'] = $bangla;
        }

        $seenStems[$key] = true;

        return new McqDraft(
            stem: $stem,
            options: $options,
            correctIndex: $correctIndex,
            explanation: mb_substr($explanation, 0, 600),
            structureId: $structureIds[$structureName] ?? null,
            difficulty: max(1, min(3, is_int($item['difficulty'] ?? null) ? $item['difficulty'] : $difficulty)),
            kind: 'ai',
            translations: $translations,
        );
    }

    /**
     * The item's Bangla version: `stem_bn`, `options_bn` (four, same order as
     * `options`, so the one answer index serves both) and `explanation_bn`.
     * The same rules as the English — distinct options, a stem that does not
     * spell out the answer, and the clinical backstop.
     *
     * @param  array<mixed>  $item
     * @return array{stem: string, options: list<string>, explanation: string}|null
     */
    private function banglaFrom(array $item, int $correctIndex, LearningContext $context): ?array
    {
        $stem = $item['stem_bn'] ?? $item['question_bn'] ?? null;
        $options = $item['options_bn'] ?? null;

        if (! is_string($stem) || ! is_array($options) || count($options) !== 4 || ! array_is_list($options)) {
            return null;
        }

        $stem = $this->clean($stem);
        $length = mb_strlen($stem);

        if ($length < 6 || $length > (int) config('ai.agents.quizmaster.max_stem_length', 300) || ! BanglaText::isBangla($stem)) {
            return null;
        }

        $labels = [];
        $maxLength = (int) config('ai.agents.quizmaster.max_option_length', 200);

        foreach ($options as $option) {
            if (! is_string($option)) {
                return null;
            }

            $label = $this->clean($option);

            if ($label === '' || mb_strlen($label) > $maxLength) {
                return null;
            }

            $labels[] = $label;
        }

        if (count(array_unique(array_map(fn (string $label): string => $this->normalise($label), $labels))) !== 4) {
            return null;
        }

        // A stem that spells out the right option is not a question.
        $answer = $labels[$correctIndex] ?? '';

        if (mb_strlen($answer) >= 3 && str_contains(mb_strtolower($stem), mb_strtolower($answer))) {
            return null;
        }

        $explanation = is_string($item['explanation_bn'] ?? null) ? $this->clean($item['explanation_bn']) : '';

        foreach ([$stem, $explanation, ...$labels] as $text) {
            if ($text !== '' && $this->safety->validate($text, $context, false, 'bn')->replaced) {
                return null;
            }
        }

        return ['stem' => $stem, 'options' => $labels, 'explanation' => mb_substr($explanation, 0, 600)];
    }

    public function normalise(string $stem): string
    {
        return trim(preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', mb_strtolower($stem)) ?? '');
    }

    /**
     * @param  array<mixed>  $item
     * @return array{0: list<string>|null, 1: int|null}
     */
    private function optionsFrom(array $item): array
    {
        $raw = $item['options'] ?? null;

        if (! is_array($raw) || count($raw) !== 4 || ! array_is_list($raw)) {
            return [null, null];
        }

        $labels = [];
        $flagged = [];

        foreach ($raw as $index => $option) {
            if (is_string($option)) {
                $labels[] = $this->clean($option);
            } elseif (is_array($option) && is_string($option['label'] ?? null)) {
                $labels[] = $this->clean($option['label']);

                if (($option['correct'] ?? false) === true) {
                    $flagged[] = $index;
                }
            } else {
                return [null, null];
            }
        }

        $maxLength = (int) config('ai.agents.quizmaster.max_option_length', 200);

        foreach ($labels as $label) {
            if ($label === '' || mb_strlen($label) > $maxLength) {
                return [null, null];
            }
        }

        if (count(array_unique(array_map(fn (string $label): string => $this->normalise($label), $labels))) !== 4) {
            return [null, null];
        }

        $index = $item['correct_index'] ?? $item['answer_index'] ?? null;

        if ($flagged !== []) {
            // Flags and an index must agree, and exactly one may be flagged.
            if (count($flagged) !== 1 || ($index !== null && $index !== $flagged[0])) {
                return [null, null];
            }

            $index = $flagged[0];
        }

        if (! is_int($index) || $index < 0 || $index > 3) {
            return [null, null];
        }

        return [$labels, $index];
    }

    private function clean(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }
}
