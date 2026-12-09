<?php

declare(strict_types=1);

namespace App\Services\AI\Actions;

/**
 * Lifts the fenced ```actions block out of a model reply.
 *
 * The model is asked (ActionsFragment) to put its 3D requests in one fenced
 * block of JSON. This class strips every such block from the answer — a
 * malformed one too, so a student never reads half a JSON array — and returns
 * whatever decoded as the raw, still untrusted, action list. It validates
 * nothing: that is TutorActionValidator's job. It never throws.
 */
final class TutorActionParser
{
    /** A block larger than this is not an action list; it is dropped unread. */
    private const MAX_BLOCK_BYTES = 16_384;

    /** Raw entries kept for the validator; it keeps at most eight of them. */
    private const MAX_RAW = 32;

    /** JSON nesting allowed: a list of objects holding a list of ids. */
    private const MAX_DEPTH = 6;

    /**
     * A fenced block labelled `actions`, closed by a fence or by the end of
     * the reply (a model that ran out of tokens mid-block).
     */
    private const BLOCK = '/(?:^|\R)[ \t]*```[ \t]*actions[ \t]*\R(.*?)(?:\R[ \t]*```[ \t]*(?=\R|$)|\z)/isu';

    /**
     * @return array{content: string, raw: list<mixed>}
     */
    public function extract(string $content): array
    {
        $raw = [];

        $stripped = preg_replace_callback(
            self::BLOCK,
            function (array $match) use (&$raw): string {
                if ($raw === []) {
                    $raw = $this->decode($match[1]);
                }

                return "\n";
            },
            $content,
        );

        // A pattern failure (catastrophic backtracking, invalid UTF-8) keeps
        // the reply as it was rather than losing the answer.
        if (! is_string($stripped)) {
            return ['content' => trim($content), 'raw' => []];
        }

        $clean = preg_replace("/\n{3,}/", "\n\n", trim($stripped));

        return [
            'content' => is_string($clean) ? $clean : trim($stripped),
            'raw' => $raw,
        ];
    }

    /**
     * @return list<mixed>
     */
    private function decode(string $body): array
    {
        if (strlen($body) > self::MAX_BLOCK_BYTES) {
            return [];
        }

        $decoded = json_decode(trim($body), true, self::MAX_DEPTH);

        if (! is_array($decoded)) {
            return [];
        }

        // Tolerated shapes: a list of actions, `{"actions": [...]}`, or one
        // bare action object.
        if (! array_is_list($decoded)) {
            $decoded = isset($decoded['actions']) && is_array($decoded['actions']) && array_is_list($decoded['actions'])
                ? $decoded['actions']
                : (isset($decoded['type']) ? [$decoded] : []);
        }

        return array_slice($decoded, 0, self::MAX_RAW);
    }
}
