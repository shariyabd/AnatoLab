<?php

declare(strict_types=1);

use App\Services\Demo\ShowMeRequestDetector;
use App\Services\Demo\ShowMeText;

/*
| Handover 30 phase 3: the deterministic show-me detector, en + bn.
*/

it('recognises English show-me requests', function (string $text): void {
    expect((new ShowMeRequestDetector)->isShowMe($text))->toBeTrue();
})->with([
    'Show me how oxygenated blood travels',
    'SHOW ME the pulmonary circulation!',
    'Can you demonstrate the systemic circulation?',
    'Walk me through the path of oxygen',
    'take me through blood flow to the lungs',
    'How does blood flow through the heart?',
    'how does oxygen get in and where does it go',
    'What is the path taken by blood?',
    'trace the airway',
]);

it('recognises Bangla show-me requests, whatever the keyboard', function (string $text): void {
    expect((new ShowMeRequestDetector)->isShowMe($text))->toBeTrue();
})->with([
    'দেখাও অক্সিজেনসমৃদ্ধ রক্ত কীভাবে যায়',
    'ফুসফুসীয় সংবহন দেখান',
    'আমাকে দেখিয়ে দাও',
    'তুমি কি দেখাতে পারো?',
    'রক্ত কীভাবে প্রবাহিত হয়?',
    // য typed with a separate nukta.
    "রক্ত কীভাবে যা\u{09AF}\u{09BC}",
]);

it('ignores ordinary questions', function (string $text): void {
    expect((new ShowMeRequestDetector)->isShowMe($text))->toBeFalse();
})->with([
    'What is the aorta?',
    'Where is the left ventricle?',
    'How many chambers does the heart have?',
    'Tell me about the showroom of the heart',
    'মহাধমনি কী?',
    '',
]);

it('normalises punctuation, case and Bangla nukta forms', function (): void {
    expect(ShowMeText::normalise('  Oxygen-rich   BLOOD!! '))->toBe('oxygen rich blood')
        ->and(ShowMeText::normalise('দেহ-সংবহন।'))->toBe('দেহ সংবহন')
        ->and(ShowMeText::normalise("যা\u{09AF}\u{09BC}"))->toBe(ShowMeText::normalise('যায়'));
});
