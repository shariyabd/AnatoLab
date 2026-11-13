<?php

declare(strict_types=1);

use App\Enums\Concerns\TranslatesLabel;
use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;
use App\Enums\MasteryFactor;
use App\Enums\MissionType;
use App\Enums\QuestionType;
use App\Enums\StructureRelationType;
use App\Support\I18n\Phrase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/*
| The lang/<locale>/*.php domain files behind server-built prose
| (handover 19, lane B-SERVICE-I18N): enum labels, recommendation and activity
| lines, mission feedback, exam titles and simulation summaries.
|
| Bangla must cover every English key with the same placeholders, and write its
| own numbers in Bangla digits — the only ASCII digits allowed are the plural
| range markers ({0}, [1,*]) the translator reads and strips.
*/

dataset('service lang domains', ['enums', 'progress', 'missions', 'exams', 'simulation']);

/**
 * @return array<string, string>
 */
function serviceLangLines(string $locale, string $domain): array
{
    /** @var array<string, mixed> $lines */
    $lines = require lang_path("{$locale}/{$domain}.php");

    return Arr::dot($lines);
}

/**
 * @return list<string>
 */
function serviceLangPlaceholders(string $line): array
{
    preg_match_all('/:([a-z_]+)/', $line, $matches);
    $names = array_values(array_unique($matches[1]));
    sort($names);

    return $names;
}

it('gives Bangla every English key, with the same placeholders', function (string $domain): void {
    $en = serviceLangLines('en', $domain);
    $bn = serviceLangLines('bn', $domain);

    expect(array_keys($bn))->toEqualCanonicalizing(array_keys($en));

    foreach ($en as $key => $line) {
        expect($bn[$key])->toBeString()->not->toBe('', "bn {$domain}.{$key} is empty")
            ->and(serviceLangPlaceholders($bn[$key]))->toBe(serviceLangPlaceholders($line), "{$domain}.{$key} placeholders differ");
    }
})->with('service lang domains');

it('writes no ASCII digits in Bangla prose', function (string $domain): void {
    foreach (serviceLangLines('bn', $domain) as $key => $line) {
        $prose = preg_replace('/[\{\[][^\]\}]*[\}\]]/', '', $line);

        expect($prose)->not->toMatch('/[0-9]/', "bn {$domain}.{$key} has an ASCII digit");
    }
})->with('service lang domains');

it('labels every case of every translated enum in both locales', function (): void {
    $checked = 0;

    foreach (glob(app_path('Enums/*.php')) ?: [] as $file) {
        $class = 'App\\Enums\\'.basename($file, '.php');

        if (! in_array(TranslatesLabel::class, class_uses($class), true)) {
            continue;
        }

        $group = Str::snake(class_basename($class));

        foreach ($class::cases() as $case) {
            foreach (['en', 'bn'] as $locale) {
                expect(Lang::has("enums.{$group}.{$case->value}", $locale, false))
                    ->toBeTrue("enums.{$group}.{$case->value} is missing in {$locale}");
            }

            $checked++;
        }
    }

    expect($checked)->toBeGreaterThan(50);
});

it('keeps the English labels the rest of the app already relies on', function (): void {
    expect(LessonStepType::Exploration->label())->toBe('3D exploration')
        ->and(MissionType::TracePathway->label('en'))->toBe('Trace the pathway')
        ->and(StructureRelationType::FlowsInto->label())->toBe('Flows into')
        ->and(DifficultyPreference::Beginner->label())->toBe('Beginner');
});

it('reads a label in the locale it is given, or the app locale when none is', function (): void {
    expect(LessonStepType::KnowledgeCheck->label('bn'))->toBe('জ্ঞান যাচাই')
        ->and(LessonStepType::KnowledgeCheck->label('en'))->toBe('Knowledge check');

    App::setLocale('bn');

    expect(QuestionType::Mcq->label())->toBe('বহুনির্বাচনি')
        ->and(QuestionType::Mcq->label('en'))->toBe('Multiple choice');
});

it('writes a recommendation reason for every mastery factor in both locales', function (): void {
    foreach (MasteryFactor::cases() as $factor) {
        expect($factor->reason('en'))->not->toStartWith('progress.')
            ->and($factor->reason('bn'))->not->toStartWith('progress.')
            ->and($factor->reason('bn'))->not->toBe($factor->reason('en'));
    }
});

it('renders numeric parameters in Bangla digits for bn only', function (): void {
    expect(Phrase::digits('0.75 L/min, 120', 'bn'))->toBe('০.৭৫ L/min, ১২০')
        ->and(Phrase::digits('0.75', 'en'))->toBe('0.75')
        ->and(Phrase::get('missions.feedback.ordered.partial', ['correct' => 2, 'total' => 10], 'bn'))
        ->toBe('১০টি ধাপের মধ্যে ২টি সঠিকভাবে অনুসরণ করেছেন।')
        ->and(Phrase::get('missions.feedback.ordered.partial', ['correct' => 2, 'total' => 10], 'en'))
        ->toBe('2 of 10 steps traced correctly.');
});

it('chooses the plural form by count in the difficulty notice', function (): void {
    expect(Phrase::choice('exams.difficulty_notice.topped_up', 1, [], 'en'))
        ->toBe('so 1 question comes from the nearest difficulty level.')
        ->and(Phrase::choice('exams.difficulty_notice.topped_up', 7, [], 'en'))
        ->toBe('so 7 questions come from the nearest difficulty levels.')
        ->and(Phrase::choice('exams.difficulty_notice.available', 0, ['level' => 'উচ্চতর'], 'bn'))
        ->toBe('এখানে উচ্চতর স্তরের কোনো প্রশ্ন নেই')
        ->and(Phrase::choice('exams.difficulty_notice.available', 3, ['level' => 'উচ্চতর'], 'bn'))
        ->toBe('এখানে উচ্চতর স্তরের মাত্র ৩টি প্রশ্ন আছে');
});
