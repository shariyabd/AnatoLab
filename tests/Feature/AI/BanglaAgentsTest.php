<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Enums\TopicType;
use App\Models\AnatomicalStructure;
use App\Models\LearningMastery;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\Question;
use App\Models\User;
use App\Services\AI\Agents\ExamDebriefAgent;
use App\Services\AI\Agents\QuizmasterAgent;
use App\Services\AI\Agents\StudyCoachAgent;
use Tests\Support\RecordingProvider;

/*
| The agents in Bangla — handover 19, lane B-TUTOR-BN.
|
| The Quizmaster writes each question in Bangla alongside the English and
| stores it as a translation (one answer key serves both); the Study Coach and
| the Examiner write in the request's locale, with Bangla digits.
*/

beforeEach(function (): void {
    $this->student = User::factory()->create();

    $this->heart = Organ::factory()->published()->create(['slug' => 'heart', 'name' => 'Heart']);
    $this->heart->setTranslations('bn', ['name' => 'হৃৎপিণ্ড']);

    $parts = [
        ['Left Ventricle', 'বাম নিলয়', 'Ventriculus sinister', 'Pumps oxygenated blood into the aorta.', 'অক্সিজেনসমৃদ্ধ রক্ত মহাধমনিতে পাম্প করে।'],
        ['Right Ventricle', 'ডান নিলয়', 'Ventriculus dexter', 'Pumps deoxygenated blood to the lungs.', 'অক্সিজেনহীন রক্ত ফুসফুসে পাম্প করে।'],
        ['Left Atrium', 'বাম অলিন্দ', 'Atrium sinistrum', 'Receives oxygenated blood from the lungs.', 'ফুসফুস থেকে অক্সিজেনসমৃদ্ধ রক্ত গ্রহণ করে।'],
        ['Right Atrium', 'ডান অলিন্দ', 'Atrium dextrum', 'Receives deoxygenated blood from the body.', 'দেহ থেকে অক্সিজেনহীন রক্ত গ্রহণ করে।'],
        ['Aorta', 'মহাধমনি', 'Aorta', 'Carries oxygenated blood to the body.', 'অক্সিজেনসমৃদ্ধ রক্ত সারা দেহে বয়ে নেয়।'],
    ];

    $this->structures = collect($parts)->map(function (array $part): AnatomicalStructure {
        $structure = AnatomicalStructure::factory()->published()->for($this->heart)->create([
            'name' => $part[0], 'ta_term' => $part[2], 'function' => $part[3], 'location' => null,
        ]);
        $structure->setTranslations('bn', ['name' => $part[1], 'function' => $part[4]]);

        return $structure;
    });

    $lungs = Organ::factory()->published()->create(['name' => 'Lungs', 'slug' => 'lungs']);

    foreach (['Trachea', 'Left Bronchus', 'Alveoli', 'Pleura'] as $name) {
        AnatomicalStructure::factory()->published()->for($lungs)->create(['name' => $name]);
    }
});

it('lists the four agents in Bangla', function (): void {
    $this->actingAs($this->student);

    $agents = $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/ai/agents')->assertOk()->json('data');

    expect(array_column($agents, 'key'))->toBe(['tutor', 'quizmaster', 'study-coach', 'examiner'])
        ->and(array_column($agents, 'name'))->toBe(['টিউটর', 'কুইজমাস্টার', 'স্টাডি কোচ', 'পরীক্ষক']);
});

it('writes offline practice questions in Bangla with the same options in the same order', function (): void {
    $batch = app(QuizmasterAgent::class)->generateBatch($this->student, $this->heart, null, 5, seed: 7, locale: 'bn');

    expect($batch->questionIds)->toHaveCount(5);

    $questions = Question::query()->whereKey($batch->questionIds)->with('options')->get();

    foreach ($questions as $question) {
        $stem = $question->translated('question', 'bn');

        expect($stem)->not->toBe($question->question)
            ->and($stem)->toMatch('/\p{Bengali}/u')
            ->and($stem)->toEndWith('?');

        $english = $question->options->sortBy('value')->values();
        $labels = $english->map(fn ($option): string => (string) $option->translated('label', 'bn'))->all();

        expect(array_unique($labels))->toHaveCount(4);

        // The Bangla label of each option translates its own English label:
        // one answer key, correct in both languages.
        foreach ($english as $option) {
            $structure = $this->structures->firstWhere('name', $option->label);

            if ($structure !== null) {
                expect($option->translated('label', 'bn'))->toBe($structure->translated('name', 'bn'));
            }
        }
    }
});

it('stores Bangla alongside the English even when the request is English', function (): void {
    $batch = app(QuizmasterAgent::class)->generateBatch($this->student, $this->heart, null, 3, seed: 3);
    $question = Question::query()->findOrFail($batch->questionIds[0]);

    expect($question->question)->not->toMatch('/\p{Bengali}/u')
        ->and($question->translated('question', 'bn'))->toMatch('/\p{Bengali}/u');
});

it('asks a real model for Bangla and drops items without it', function (): void {
    $withBangla = [
        'stem' => 'Which chamber receives blood from the lungs?',
        'options' => ['Left Atrium', 'Right Atrium', 'Aorta', 'Right Ventricle'],
        'correct_index' => 0,
        'explanation' => 'The pulmonary veins drain into the left atrium.',
        'structure' => 'Left Atrium',
        'stem_bn' => 'কোন প্রকোষ্ঠ ফুসফুস থেকে রক্ত গ্রহণ করে?',
        'options_bn' => ['বাম অলিন্দ', 'ডান অলিন্দ', 'মহাধমনি', 'ডান নিলয়'],
        'explanation_bn' => 'ফুসফুসীয় শিরা বাম অলিন্দে রক্ত ঢালে।',
    ];
    $withoutBangla = ['stem' => 'Which structure arches over the heart?', 'options' => ['Aorta', 'Left Atrium', 'Right Atrium', 'Right Ventricle'], 'correct_index' => 0];

    $provider = RecordingProvider::answering(json_encode(['questions' => [$withBangla, $withoutBangla]], JSON_THROW_ON_ERROR));
    app()->instance(AIProviderInterface::class, $provider);

    $batch = app(QuizmasterAgent::class)->generateBatch($this->student, $this->heart, null, 2, seed: 1, locale: 'bn');

    expect($batch->rejected)->toBe(1)
        ->and($provider->prompt())->toContain('options_bn')
        ->and($provider->prompt())->toContain('Left Ventricle (বাংলা: বাম নিলয়)');

    $written = Question::query()->where('question', 'Which chamber receives blood from the lungs?')->with('options')->firstOrFail();
    $correct = $written->options->firstWhere('is_correct', true);

    expect($written->translated('question', 'bn'))->toBe('কোন প্রকোষ্ঠ ফুসফুস থেকে রক্ত গ্রহণ করে?')
        ->and($correct->label)->toBe('Left Atrium')
        ->and($correct->translated('label', 'bn'))->toBe('বাম অলিন্দ');
});

it('starts a practice session in Bangla and serves the Bangla questions', function (): void {
    $this->actingAs($this->student);

    $session = $this->withHeader('Accept-Language', 'bn')
        ->postJson('/api/v1/ai/practice', ['organ_slug' => 'heart', 'count' => 5])
        ->assertCreated()
        ->json('data');

    expect($session['source'])->toBe('offline')
        ->and((string) json_encode($session))->not->toContain('is_correct');

    // Titled in Bangla with the Bangla organ name, not "AI practice · Heart".
    expect(App\Models\AssessmentSession::query()->where('uuid', $session['sessionId'])->value('title'))
        ->toBe('AI অনুশীলন: হৃৎপিণ্ড');
});

it('plans study in Bangla with Bangla names and digits', function (): void {
    $ventricle = $this->structures->first();
    LearningMastery::factory()->for($this->student)->forTopic(TopicType::Structure, $ventricle->id)->scoring(22.5)->create([
        'attempts' => 4,
        'correct_attempts' => 1,
    ]);
    $lesson = Lesson::factory()->published()->for($this->heart)->create(['slug' => 'blood-circulation', 'title' => 'Blood circulation']);
    $lesson->setTranslations('bn', ['title' => 'রক্তসংবহন']);

    $plan = app(StudyCoachAgent::class)->plan($this->student, locale: 'bn');

    expect($plan->focusAreas[0]->name)->toBe('বাম নিলয়')
        ->and($plan->focusAreas[0]->reason)->toBe('৪ বারের মধ্যে ১ বার সঠিক উত্তর।')
        ->and($plan->steps[0]->title)->toBe('রক্তসংবহন')
        ->and($plan->steps[0]->href)->toBe('/lessons/blood-circulation')
        ->and(array_column(array_map(fn ($step): array => (array) $step, $plan->steps), 'title'))->toContain('বাম নিলয় আবার দেখুন')
        ->and($plan->summary)->toContain('এই মুহূর্তে আপনার সবচেয়ে দুর্বল জায়গা বাম নিলয়, দক্ষতা ২৩%')
        ->and($plan->summary)->not->toMatch('/[0-9]/');
});

it('returns the study plan in the request locale over HTTP', function (): void {
    $this->actingAs($this->student);

    $summary = $this->withHeader('Accept-Language', 'bn')->postJson('/api/v1/ai/study-plan', [])->assertOk()->json('data.summary');

    expect($summary)->toContain('আপনি সবে শুরু করেছেন');
});

it('debriefs an exam in Bangla', function (): void {
    $debrief = app(ExamDebriefAgent::class)->debrief($this->student, [
        'title' => 'Heart exam',
        'percent' => 55,
        'passed' => false,
        'passMark' => 70,
        'byOrgan' => [
            ['slug' => 'heart', 'name' => 'হৃৎপিণ্ড', 'correct' => 9, 'total' => 10, 'percent' => 90],
            ['slug' => 'lungs', 'name' => 'ফুসফুস', 'correct' => 2, 'total' => 10, 'percent' => 20],
        ],
        'weakStructures' => [['id' => $this->structures->first()->id, 'name' => 'বাম নিলয়', 'organSlug' => 'heart', 'missed' => 3]],
        'integrity' => ['eventCount' => 2, 'flagged' => true],
    ], 'bn');

    expect($debrief->summary)
        ->toContain('এই সেশনে আপনি পেয়েছেন ৫৫%, যা পাস নম্বর ৭০%-এর চেয়ে ১৫ পয়েন্ট কম।')
        ->toContain('সবচেয়ে বেশি অনুশীলন দরকার ফুসফুসের অংশে (২০%)')
        ->toContain('শুরু করুন বাম নিলয় দিয়ে')
        ->toContain('২টি ঘটনা')
        ->not->toContain('Heart exam')
        ->and($debrief->strengths)->toBe(['হৃৎপিণ্ড: ১০টির মধ্যে ৯টি সঠিক (৯০%)'])
        ->and($debrief->focus)->toContain('বাম নিলয়: ৩ বার ভুল')
        ->and(array_column($debrief->nextSteps, 'title'))->toContain('মডেলে বাম নিলয় আবার দেখুন')
        ->and(array_column($debrief->nextSteps, 'title'))->toContain('আরেকটি অনুশীলন পরীক্ষা দিন');
});
