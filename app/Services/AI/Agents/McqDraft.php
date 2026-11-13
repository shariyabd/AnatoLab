<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

/**
 * One validated multiple-choice question, ready to store.
 *
 * `translations` carries the same question in other locales (handover 19),
 * options in the same order as `options`, so the one correct index is right
 * in every language.
 *
 * Only McqValidator and OfflineMcqGenerator build these, and both guarantee the
 * invariants the Quizmaster promises: four distinct options, exactly one
 * correct, a stem of sensible length. Server-side only — it carries the key.
 */
final readonly class McqDraft
{
    /**
     * @param  list<string>  $options  exactly four, distinct, in display order
     * @param  int  $correctIndex  0-3, the single correct option
     * @param  int|null  $structureId  the structure the question is about, for
     *                                 mastery attribution; never sent to a client
     * @param  string  $kind  how it was written, for review: ai or an offline template name
     * @param  array<string, array{stem: string, options: list<string>, explanation: string}>  $translations  by locale
     */
    public function __construct(
        public string $stem,
        public array $options,
        public int $correctIndex,
        public string $explanation,
        public ?int $structureId,
        public int $difficulty,
        public string $kind,
        public array $translations = [],
    ) {}
}
