<?php

declare(strict_types=1);

use App\Services\AI\Actions\TutorActionParser;

/*
| Handover 21, phase 3 — the parser lifts the ```actions block out of a model
| reply, tolerates every malformed shape, and never throws.
*/

it('extracts a well-formed block and strips it from the answer', function (): void {
    $reply = "The left ventricle pumps blood to the body.\n\n```actions\n"
        .'[{"type":"focus","structureId":"12"}]'
        ."\n```\nFOLLOW-UP: Why is it thick? || What is the aorta?";

    $result = (new TutorActionParser)->extract($reply);

    expect($result['raw'])->toBe([['type' => 'focus', 'structureId' => '12']])
        ->and($result['content'])->toBe("The left ventricle pumps blood to the body.\n\nFOLLOW-UP: Why is it thick? || What is the aorta?")
        ->and($result['content'])->not->toContain('```');
});

it('survives malformed input without throwing', function (string $reply, array $raw, string $content): void {
    $result = (new TutorActionParser)->extract($reply);

    expect($result['raw'])->toBe($raw)
        ->and($result['content'])->toBe($content);
})->with([
    'no block' => ['Just an answer.', [], 'Just an answer.'],
    'empty reply' => ['', [], ''],
    'broken JSON is stripped' => ["Answer.\n```actions\n[{\"type\":\"focus\",\n```", [], 'Answer.'],
    'unterminated block' => ["Answer.\n```actions\n[{\"type\":\"clear\"}]", [['type' => 'clear']], 'Answer.'],
    'object wrapper' => ["A.\n```actions\n{\"actions\":[{\"type\":\"clear\"}]}\n```", [['type' => 'clear']], 'A.'],
    'single object' => ["A.\n```actions\n{\"type\":\"clear\"}\n```", [['type' => 'clear']], 'A.'],
    'scalar JSON' => ["A.\n```actions\n42\n```", [], 'A.'],
    'string JSON' => ["A.\n```actions\n\"<script>alert(1)</script>\"\n```", [], 'A.'],
    'object without type' => ["A.\n```actions\n{\"foo\":1}\n```", [], 'A.'],
    'too deep' => ["A.\n```actions\n[[[[[[[[[[1]]]]]]]]]]\n```", [], 'A.'],
    'upper-case label' => ["A.\n```ACTIONS\n[{\"type\":\"clear\"}]\n```", [['type' => 'clear']], 'A.'],
    'other fences are kept' => ["A.\n```json\n[1]\n```", [], "A.\n```json\n[1]\n```"],
    'two blocks, first wins, both stripped' => [
        "A.\n```actions\n[{\"type\":\"clear\"}]\n```\nB.\n```actions\n[{\"type\":\"focus\"}]\n```",
        [['type' => 'clear']],
        "A.\n\nB.",
    ],
]);

it('caps how many raw entries reach the validator', function (): void {
    $many = json_encode(array_fill(0, 50, ['type' => 'clear']));
    $result = (new TutorActionParser)->extract("A.\n```actions\n{$many}\n```");

    expect($result['raw'])->toHaveCount(32);
});

it('drops an oversized block unread', function (): void {
    $huge = json_encode(array_fill(0, 2000, ['type' => 'focus', 'structureId' => str_repeat('x', 20)]));
    $result = (new TutorActionParser)->extract("A.\n```actions\n{$huge}\n```");

    expect($result['raw'])->toBe([])
        ->and($result['content'])->toBe('A.');
});

it('never throws on invalid UTF-8', function (): void {
    $result = (new TutorActionParser)->extract("A.\xB1\x31\n```actions\n[]\n```");

    expect($result['raw'])->toBe([]);
});
