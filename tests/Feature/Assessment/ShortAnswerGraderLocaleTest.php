<?php

declare(strict_types=1);

use App\Models\Question;
use App\Services\Assessment\ShortAnswerGrader;

/*
| ShortAnswerGrader in Bangla (handover 19, C3): the answer's locale picks the
| rubric (`metadata.rubric_bn`, falling back to `metadata.rubric`), Bangla is
| normalised without being transliterated away, and the English rubric still
| counts for a Bangla reader who types the English term.
*/

function gradedQuestion(array $metadata): Question
{
    return new Question(['metadata' => $metadata]);
}

beforeEach(function (): void {
    $this->grader = new ShortAnswerGrader;
    $this->question = gradedQuestion([
        'rubric' => ['accepted' => ['left ventricle']],
        'rubric_bn' => ['accepted' => ['বাম নিলয়']],
    ]);
});

it('grades a Bangla answer against the Bangla rubric', function (): void {
    expect($this->grader->grade($this->question, 'এটা বাম নিলয়।', 'bn'))->toBeTrue()
        ->and($this->grader->grade($this->question, 'ডান অলিন্দ', 'bn'))->toBeFalse();
});

it('infers the locale from the script when the caller does not know it', function (): void {
    expect($this->grader->grade($this->question, 'বাম নিলয়'))->toBeTrue()
        ->and($this->grader->grade($this->question, 'Left ventricle.'))->toBeTrue();
});

it('accepts the English term from a Bangla reader', function (): void {
    expect($this->grader->grade($this->question, 'left ventricle', 'bn'))->toBeTrue();
});

it('falls back to the English rubric when no Bangla rubric is authored', function (): void {
    $question = gradedQuestion(['rubric' => ['accepted' => ['aorta']]]);

    expect($this->grader->grade($question, 'aorta', 'bn'))->toBeTrue()
        ->and(ShortAnswerGrader::rubricFor($question, 'bn'))->toBe(['accepted' => ['aorta']]);
});

it('ignores punctuation, the danda and zero-width joiners in Bangla', function (): void {
    expect($this->grader->grade($this->question, "বাম\u{200C} নিলয়!!", 'bn'))->toBeTrue()
        ->and($this->grader->grade($this->question, '  বাম   নিলয়।  ', 'bn'))->toBeTrue();
});

it('composes decomposed vowel signs before comparing', function (): void {
    // "পাইলোরাস" typed with ো as its two halves (U+09C7 U+09BE).
    $question = gradedQuestion(['rubric' => ['accepted' => ['pylor']], 'rubric_bn' => ['accepted' => ['পাইলোর']]]);

    expect($this->grader->grade($question, "পাইল\u{09C7}\u{09BE}রাস", 'bn'))->toBeTrue();
});

it('honours required phrases in a Bangla rubric', function (): void {
    $question = gradedQuestion([
        'rubric' => ['accepted' => ['ventricle']],
        'rubric_bn' => ['required' => ['বাম', 'নিলয়']],
    ]);

    expect($this->grader->grade($question, 'বাম নিলয়', 'bn'))->toBeTrue()
        ->and($this->grader->grade($question, 'নিলয়', 'bn'))->toBeFalse();
});

it('marks an empty or un-gradeable answer wrong in either language', function (): void {
    expect($this->grader->grade($this->question, '   ', 'bn'))->toBeFalse()
        ->and($this->grader->grade(gradedQuestion([]), 'বাম নিলয়', 'bn'))->toBeFalse();
});
