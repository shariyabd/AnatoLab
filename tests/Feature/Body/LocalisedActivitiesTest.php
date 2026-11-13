<?php

declare(strict_types=1);

use App\Http\Resources\Progress\AchievementResource;
use App\Models\Achievement;
use App\Models\AnatomicalStructure;
use App\Models\Mission;
use App\Models\Organ;
use App\Models\Simulation;
use App\Models\User;
use Database\Factories\SimulationFactory;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Tests\Support\ExamFixture;

/*
| Handover 19 (C3): exams, missions, simulations and achievements in the
| request's locale. Translated JSON (mission and simulation configuration)
| takes prose from the translation and structure from the English row, so a
| translation can never move an answer.
*/

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
});

describe('exams', function (): void {
    beforeEach(function (): void {
        $this->fixture = ExamFixture::organ('heart', mcq: 3, spatial: 1, short: 1);
        $this->fixture->organ->setTranslation('bn', 'name', 'হৃৎপিণ্ড');

        foreach ($this->fixture->mcq as $index => $question) {
            $question->setTranslations('bn', ['question' => "প্রশ্ন {$index}", 'explanation' => "কারণ {$index}"]);
            $this->fixture->right[$question->id]->setTranslation('bn', 'label', "সঠিক {$index}");
            $this->fixture->wrong[$question->id]->setTranslation('bn', 'label', 'ভুল');
        }

        $this->fixture->structures[0]->setTranslation('bn', 'name', 'মহাধমনি');
    });

    it('serves the paper in Bangla without an answer key', function (): void {
        $response = $this->withHeader('Accept-Language', 'bn')
            ->postJson('/api/v1/assessments', ExamFixture::startBody(['mode' => 'exam', 'question_count' => 5]))
            ->assertCreated();

        $questions = collect($response->json('data.questions'));
        $mcq = $questions->firstWhere('id', (string) $this->fixture->mcq[0]->id);

        expect($mcq['question'])->toBe('প্রশ্ন 0')
            ->and(collect($mcq['options'])->pluck('label')->sort()->values()->all())->toBe(['ভুল', 'সঠিক 0'])
            ->and($response->json('data.organs.heart.name'))->toBe('হৃৎপিণ্ড')
            ->and($response->json())->toCarryNoAnswerKey();
    });

    it('reviews the result in Bangla, naming answers and structures in Bangla', function (): void {
        $id = $this->withHeader('Accept-Language', 'bn')
            ->postJson('/api/v1/assessments', ExamFixture::startBody(['mode' => 'exam', 'question_count' => 5]))
            ->json('data.id');

        $question = $this->fixture->mcq[0];
        $this->withHeader('Accept-Language', 'bn')->postJson("/api/v1/assessments/{$id}/answers", [
            'question_id' => $question->id,
            ...$this->fixture->wrongBody($question),
        ])->assertOk();

        $result = $this->withHeader('Accept-Language', 'bn')
            ->postJson("/api/v1/assessments/{$id}/submit")
            ->assertOk();

        $review = collect($result->json('data.review'))->firstWhere('questionId', (string) $question->id);

        expect($review['question'])->toBe('প্রশ্ন 0')
            ->and($review['yourAnswer'])->toBe('ভুল')
            ->and($review['correctLabel'])->toBe('সঠিক 0')
            ->and($review['explanation'])->toBe('কারণ 0')
            ->and($result->json('data.byOrgan.0.name'))->toBe('হৃৎপিণ্ড')
            ->and(collect($result->json('data.weakStructures'))->pluck('name')->all())->toContain('মহাধমনি');
    });

    it('grades an exam short answer typed in Bangla against the Bangla rubric at submit', function (): void {
        $short = $this->fixture->short[0];
        $short->metadata = [...$short->metadata, 'rubric_bn' => ['accepted' => ['মহাধমনি']]];
        $short->save();

        $id = $this->postJson('/api/v1/assessments', ExamFixture::startBody(['mode' => 'exam', 'question_count' => 5]))
            ->json('data.id');

        $this->postJson("/api/v1/assessments/{$id}/answers", [
            'question_id' => $short->id,
            'answer_text' => 'এটি মহাধমনি',
        ])->assertOk();

        $review = collect($this->postJson("/api/v1/assessments/{$id}/submit")->json('data.review'))
            ->firstWhere('questionId', (string) $short->id);

        expect($review['wasCorrect'])->toBeTrue();
    });
});

describe('missions', function (): void {
    it('translates prompts and hints but never the target of a step', function (): void {
        $organ = Organ::factory()->published()->create(['slug' => 'heart']);
        $structures = AnatomicalStructure::factory()->published()->for($organ)->count(2)->sequence(
            ['slug' => 'left-atrium', 'name' => 'Left atrium'],
            ['slug' => 'aorta', 'name' => 'Aorta'],
        )->create()->all();

        $mission = Mission::factory()->published()->tracing($structures)->create(['slug' => 'trace-the-blood', 'title' => 'Trace the Blood']);
        $mission->setTranslations('bn', [
            'title' => 'রক্তের পথ ধরুন',
            'configuration' => ['steps' => [
                ['prompt' => 'রক্ত কোথায় যায়?', 'hint' => 'প্রবাহ অনুসরণ করুন।', 'structure_id' => 'aorta'],
                ['prompt' => 'এর পর কোথায়?'],
            ]],
        ]);

        $response = $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/missions/trace-the-blood')->assertOk();

        expect($response->json('data.title'))->toBe('রক্তের পথ ধরুন')
            ->and($response->json('data.steps.0.prompt'))->toBe('রক্ত কোথায় যায়?')
            ->and($response->json('data.steps.0.hint'))->toBe('প্রবাহ অনুসরণ করুন।')
            ->and($response->json('data.steps.1.hint'))->toBe('Follow the flow.')
            ->and($response->json())->toCarryNoAnswerKey();

        // The translated `structure_id` is ignored: the first step's answer is
        // still the left atrium, so clicking it scores.
        $this->withHeader('Accept-Language', 'bn')
            ->postJson('/api/v1/missions/trace-the-blood/attempt', [
                'steps' => [
                    ['selectedStructureId' => $structures[0]->id, 'hintUsed' => false],
                    ['selectedStructureId' => $structures[1]->id, 'hintUsed' => false],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.perStep.0.outcome', 'correct')
            ->assertJsonPath('data.perStep.0.prompt', 'রক্ত কোথায় যায়?');
    });
});

describe('simulations', function (): void {
    it('translates labels and explanations but keeps ids and effects', function (): void {
        $organ = Organ::factory()->published()->create(['slug' => 'heart']);
        $simulation = Simulation::factory()->published()->for($organ)->create(['slug' => 'mitral-valve', 'title' => 'Mitral valve']);

        $configuration = SimulationFactory::defaultConfiguration();
        $configuration['actions'][0]['label'] = 'মাইট্রাল ভালভ পুরোপুরি বন্ধ হয় না';
        $configuration['actions'][0]['id'] = 'renamed';
        $configuration['explanations']['baseline'] = 'সব কিছু স্বাভাবিকভাবে চলছে।';
        $simulation->setTranslations('bn', ['title' => 'মাইট্রাল ভালভ', 'configuration' => $configuration]);

        $this->withHeader('Accept-Language', 'bn')
            ->get('/simulations/mitral-valve')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('simulation.title', 'মাইট্রাল ভালভ')
                ->where('simulation.actions.0.id', 'impair_mitral')
                ->where('simulation.actions.0.label', 'মাইট্রাল ভালভ পুরোপুরি বন্ধ হয় না')
                ->where('step.explanation', 'সব কিছু স্বাভাবিকভাবে চলছে।'));

        $this->withHeader('Accept-Language', 'bn')
            ->postJson('/api/v1/simulations/mitral-valve/event', ['actionId' => 'impair_mitral'])
            ->assertOk()
            ->assertJsonPath('data.actionLabel', 'মাইট্রাল ভালভ পুরোপুরি বন্ধ হয় না');
    });
});

describe('achievements', function (): void {
    it('names an achievement in the application locale, one query for a list', function (): void {
        $achievements = Achievement::factory()->count(5)->create();

        foreach ($achievements as $achievement) {
            $achievement->setTranslation('bn', 'name', 'অর্জন '.$achievement->id);
        }

        App::setLocale('bn');
        $fresh = Achievement::query()->orderBy('id')->get();

        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        $resolved = AchievementResource::collection($fresh)->resolve();

        expect($queries)->toBe(1)
            ->and($resolved[0]['name'])->toBe('অর্জন '.$fresh[0]->id)
            ->and($resolved[0]['description'])->toBe($fresh[0]->description);
    });
});
