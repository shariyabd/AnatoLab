<?php

declare(strict_types=1);

use App\Enums\LearningEventType;
use App\Models\AnatomicalStructure;
use App\Models\AssessmentSession;
use App\Models\Certificate;
use App\Models\LearningEvent;
use App\Models\Mission;
use App\Models\Question;
use App\Models\Simulation;
use App\Models\User;
use App\Services\Progress\RecommendationService;
use App\Services\Simulation\SimulationStep;
use App\Support\I18n\Locale;
use Carbon\CarbonImmutable;
use Tests\Support\ExamFixture;

/*
| Prose the server builds, in the reader's language (handover 19, lane
| B-SERVICE-I18N): recommendation titles and reasons, the activity feed,
| mission feedback, simulation summaries, exam and certificate titles.
|
| The student's saved locale drives SetLocale; controllers hand it to the
| services, which never read it from the request themselves (invariant 1).
| English output is covered, unchanged, by each feature's own tests.
*/

beforeEach(function (): void {
    $this->student = User::factory()->create(['name' => 'Rahim Uddin']);
    $this->student->locale = Locale::Bn;
    $this->student->save();
    $this->actingAs($this->student);
});

it('titles and explains a recommendation in Bangla', function (): void {
    $fixture = ExamFixture::organ('heart', mcq: 1, spatial: 0, short: 0);
    $fixture->organ->setTranslation('bn', 'name', 'হৃৎপিণ্ড');

    $this->getJson('/api/v1/progress/recommendations')
        ->assertOk()
        ->assertJsonPath('data.title', 'হৃৎপিণ্ড কুইজ')
        ->assertJsonPath('data.activityLabel', 'কুইজ')
        ->assertJsonPath(
            'data.reason',
            'হৃৎপিণ্ড নিয়ে আপনি এখনো কোনো প্রশ্নের উত্তর দেননি — আপনি কোথায় দাঁড়িয়ে আছেন, তা জানার সবচেয়ে দ্রুত উপায় এটিই।',
        );

    // The service itself defaults to English when no locale is handed in.
    $english = app(RecommendationService::class)->recommend($this->student, CarbonImmutable::now());

    expect($english?->title)->toBe('Heart quiz')
        ->and($english?->reason)->toContain('not answered anything on the Heart');
});

it('writes the recent-activity feed in Bangla, with Bangla names and digits', function (): void {
    $fixture = ExamFixture::organ('heart', mcq: 1, spatial: 0, short: 0);
    $fixture->organ->setTranslation('bn', 'name', 'হৃৎপিণ্ড');

    LearningEvent::factory()->for($this->student)
        ->ofType(LearningEventType::OrganViewed)
        ->about('organ', (int) $fixture->organ->getKey())
        ->occurredAt(now()->subHour())
        ->create();

    foreach ([3, 2, 1] as $minutesAgo) {
        LearningEvent::factory()->for($this->student)
            ->ofType(LearningEventType::QuestionAnswered)
            ->occurredAt(now()->subMinutes($minutesAgo))
            ->create();
    }

    $labels = collect($this->getJson('/api/v1/progress')->assertOk()->json('data.recentActivity'))->pluck('label')->all();

    expect($labels)->toBe(['৩টি প্রশ্নের উত্তর দিয়েছেন', 'একটি অঙ্গ খুলেছেন · হৃৎপিণ্ড']);
});

it('gives mission feedback in Bangla', function (): void {
    $organ = ExamFixture::organ('heart', mcq: 0, spatial: 0, short: 0)->organ;
    $structures = AnatomicalStructure::factory()->published()->for($organ)->count(3)->create()->all();

    Mission::factory()->published()->tracing($structures)->create(['slug' => 'trace-bn']);

    $picks = [$structures[0]->getKey(), $structures[2]->getKey(), $structures[1]->getKey()];

    $this->postJson('/api/v1/missions/trace-bn/attempt', [
        'steps' => array_map(static fn (int $id): array => [
            'selectedStructureId' => $id,
            'hintUsed' => false,
            'timeSpentMs' => 1_000,
        ], $picks),
        'durationMs' => 3_000,
    ])
        ->assertOk()
        ->assertJsonPath('data.feedback', '৩টি ধাপের মধ্যে ১টি সঠিকভাবে অনুসরণ করেছেন। পথটি ২ নম্বর ধাপে গিয়ে ভেঙে গেছে।')
        ->assertJsonPath('data.perStep.1.outcomeLabel', 'এটি নয়');
});

it('summarises a simulation step in Bangla when nobody wrote an explanation', function (): void {
    $organ = ExamFixture::organ('heart', mcq: 0, spatial: 0, short: 0)->organ;

    $configuration = [
        'initial_state' => ['output' => 1.0],
        'variables' => ['output' => ['label' => 'Cardiac output', 'unit' => 'L/min']],
        'actions' => [['id' => 'drop', 'label' => 'Output falls', 'effects' => ['output' => -0.4]]],
        'thresholds' => [[
            'when' => 'output < 0.8',
            'outcome' => 'low_flow',
            'label' => 'Flow is reduced',
        ]],
        'explanations' => [],
    ];

    $simulation = Simulation::factory()->published()->for($organ)->create([
        'slug' => 'flow-bn',
        'configuration' => $configuration,
    ]);

    // Only the text is translated; ids, effects and conditions stay English.
    $configuration['variables']['output']['label'] = 'হৃৎপিণ্ডের রক্ত নিক্ষেপণ';
    $configuration['actions'][0]['label'] = 'রক্ত নিক্ষেপণ কমে যায়';
    $configuration['thresholds'][0]['label'] = 'রক্তপ্রবাহ কমে গেছে';
    $simulation->setTranslation('bn', 'configuration', $configuration);

    // AI_PROVIDER is null in phpunit.xml: the offline tutor declines, so the
    // run's own numbers are the explanation.
    $data = $this->postJson('/api/v1/simulations/flow-bn/event', ['actionId' => 'drop'])
        ->assertOk()
        ->json('data');

    expect($data['explanationSource'])->toBe(SimulationStep::SOURCE_FALLBACK)
        ->and($data['explanation'])->toStartWith(
            'রক্তপ্রবাহ কমে গেছে। এই পরিবর্তনের পর — রক্ত নিক্ষেপণ কমে যায় — '
            .'সিমুলেশনে এখনকার মান: হৃৎপিণ্ডের রক্ত নিক্ষেপণ ০.৬ L/min।',
        )
        ->and($data['explanation'])->toContain('মানগুলো শুরুতে কেমন ছিল')
        ->and($data['explanation'])->not->toMatch('/[0-9]/')
        ->and($data['notice'])->toStartWith('এটি দেহ কীভাবে কাজ করে');
});

it('stores an exam title and its certificate in the locale they were issued in', function (): void {
    $fixture = ExamFixture::organ('heart', mcq: 10, spatial: 0, short: 0);
    $fixture->organ->setTranslation('bn', 'name', 'হৃৎপিণ্ড');

    $id = $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => 'exam',
        'question_count' => 10,
        'timed' => true,
    ]))->assertCreated()->json('data.id');

    expect(AssessmentSession::query()->where('uuid', $id)->value('title'))->toBe('হৃৎপিণ্ড পরীক্ষা');

    foreach (Question::query()->pluck('id') as $questionId) {
        $question = collect($fixture->all())->firstWhere('id', (int) $questionId);

        $this->postJson("/api/v1/assessments/{$id}/answers", [
            'question_id' => $question->id,
            ...$fixture->rightBody($question),
            'time_spent_ms' => 100,
            'hint_used' => false,
        ])->assertOk();
    }

    $this->postJson("/api/v1/assessments/{$id}/submit")->assertOk()->assertJsonPath('data.passed', true);

    $certificate = Certificate::query()->sole();

    expect($certificate->title)->toBe('হৃৎপিণ্ড পরীক্ষা')
        ->and($certificate->scope_label)->toBe('হৃৎপিণ্ড');

    // Switching language later does not rename what was issued.
    $this->student->locale = Locale::En;
    $this->student->save();

    $this->get("/certificates/{$certificate->code}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('certificate.title', 'হৃৎপিণ্ড পরীক্ষা'));
});

it('names a mixed review session in Bangla', function (): void {
    ExamFixture::organ('heart', mcq: 6, spatial: 0, short: 0);

    $id = $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'scope_type' => 'mixed',
        'scope_slug' => null,
        'question_count' => 5,
    ]))->assertCreated()->json('data.id');

    expect(AssessmentSession::query()->where('uuid', $id)->value('title'))->toBe('মিশ্র পুনরালোচনা অনুশীলন');
});
