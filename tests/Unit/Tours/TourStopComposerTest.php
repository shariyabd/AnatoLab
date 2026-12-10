<?php

declare(strict_types=1);

use App\Enums\DemonstrationStepKind;
use App\Enums\HealthTopicType;
use App\Enums\QuestionStatus;
use App\Enums\TourStopKind;
use App\Enums\TutorActionType;
use App\Models\AnatomicalStructure;
use App\Models\AnatomyPathway;
use App\Models\Organ;
use App\Models\Question;
use App\Models\Tour;
use App\Models\TourStop;
use App\Models\User;
use App\Services\Demo\DemonstrationStep;
use App\Services\Tours\TourStopComposer;
use Tests\Feature\Tours\TourContent;
use Tests\Feature\Tours\TourFixtures;

/*
| Handover 31, phase 3: TourStopComposer, one case per stop kind, available
| and unavailable.
*/

function composeStop(TourStop $stop, Organ $organ, ?User $user = null, string $locale = 'en'): App\Services\Tours\TourStopView
{
    $user ??= User::factory()->create()->refresh();
    $stop->load(['pathway', 'tour']);

    return app(TourStopComposer::class)->compose($user, $stop, $organ, $locale);
}

describe('with the seeded heart tour', function (): void {
    beforeEach(function (): void {
        TourContent::seed($this);
        $this->heart = TourContent::organ('heart');
        $this->stops = TourContent::heartTour()->stops()->get()->keyBy('key');
    });

    it('builds a structures stop with handover 30 spotlights and the intro first', function (): void {
        $view = composeStop($this->stops['valves'], $this->heart);
        $steps = $view->script?->steps ?? [];

        expect($view->available)->toBeTrue()
            ->and($view->kind)->toBe(TourStopKind::Structures)
            ->and($view->estimatedSeconds)->toBe(30)
            ->and($view->script?->title)->toBe('Valves')
            ->and($steps[0]->kind)->toBe(DemonstrationStepKind::Explain)
            ->and($steps[1]->kind)->toBe(DemonstrationStepKind::Action)
            ->and(array_map(fn ($a) => $a->type, $steps[1]->actions))
            ->toBe([TutorActionType::Clear, TutorActionType::Highlight, TutorActionType::Focus]);
    });

    it('prepends the intro to a pathway stop and keeps the pathway slug', function (): void {
        $view = composeStop($this->stops['blood-flow'], $this->heart);

        expect($view->script?->pathwaySlug)->toBe('systemic-circulation')
            ->and($view->script?->steps[0]->kind)->toBe(DemonstrationStepKind::Explain)
            ->and($view->script?->steps[0]->text)->toStartWith('Now follow the blood');
    });

    it('plays the story as one narration step', function (): void {
        $view = composeStop($this->stops['function'], $this->heart, locale: 'bn');

        expect($view->script?->steps)->toHaveCount(1)
            ->and($view->script?->steps[0])->toBeInstanceOf(DemonstrationStep::class)
            ->and($view->script?->steps[0]->kind)->toBe(DemonstrationStepKind::Explain)
            ->and($view->title)->toBe('হৃৎপিণ্ডের কাজ');
    });

    it('keeps at most three approved health statements, de-duplicated', function (): void {
        foreach (range(1, 4) as $n) {
            TourFixtures::statement($this->heart, $n % 2 === 0 ? HealthTopicType::Prevention : HealthTopicType::HealthyHabits, approved: true, body: "Approved {$n}");
        }

        $view = composeStop($this->stops['health'], $this->heart);

        expect($view->available)->toBeTrue()
            ->and($view->script)->toBeNull()
            ->and($view->statements)->toHaveCount(TourStopComposer::MAX_STATEMENTS)
            ->and(array_unique(array_map(fn ($s) => $s->id, $view->statements ?? [])))->toHaveCount(3);
    });

    it('counts only servable closing questions', function (): void {
        expect(composeStop($this->stops['check'], $this->heart)->questionCount)->toBe(4);

        TourContent::heartTour()->questions()->first()?->forceFill(['status' => QuestionStatus::Draft])->save();

        $view = composeStop($this->stops['check'], $this->heart);

        expect($view->questionCount)->toBe(3)->and($view->available)->toBeTrue();
    });
});

it('marks a stop unavailable when it has nothing to show, for every kind', function (): void {
    $organ = Organ::factory()->create();
    $tour = Tour::factory()->published()->create(['organ_id' => $organ->id]);
    $otherOrgan = Organ::factory()->create();
    AnatomicalStructure::factory()->create(['organ_id' => $otherOrgan->id, 'slug' => 'elsewhere', 'is_published' => true]);
    $tour->questions()->attach(Question::factory()->create(['organ_id' => $organ->id, 'status' => QuestionStatus::Draft])->id, ['position' => 1]);

    $stops = [
        TourStop::factory()->for($tour)->structures(['elsewhere', 'missing'])->create(['position' => 1]),
        TourStop::factory()->for($tour)->create(['position' => 2, 'kind' => TourStopKind::Pathway, 'pathway_id' => AnatomyPathway::factory()->published()->create()->id]),
        TourStop::factory()->for($tour)->create(['position' => 3, 'kind' => TourStopKind::Pathway, 'pathway_id' => null]),
        TourStop::factory()->for($tour)->create(['position' => 4, 'kind' => TourStopKind::Story]),
        TourStop::factory()->for($tour)->health(['healthy_habits', 'not-a-topic'])->create(['position' => 5]),
        TourStop::factory()->for($tour)->assessment()->create(['position' => 6]),
    ];

    TourFixtures::statement($organ, HealthTopicType::HealthyHabits, approved: false, body: 'Draft only.');

    foreach ($stops as $stop) {
        $view = composeStop($stop, $organ);

        expect($view->available)->toBeFalse("{$stop->kind->value} stop should be unavailable")
            ->and($view->script)->toBeNull()
            ->and($view->statements)->toBeNull();
    }

    expect(composeStop($stops[5], $organ)->questionCount)->toBe(0);
});
