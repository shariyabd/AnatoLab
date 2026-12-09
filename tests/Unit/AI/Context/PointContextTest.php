<?php

declare(strict_types=1);

use App\Enums\EducationLevel;
use App\Enums\TutorIntent;
use App\Enums\TutorTask;
use App\Models\AnatomicalStructure;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\User;
use App\Services\AI\Context\PointContext;
use App\Services\AI\Context\PointContextBuilder;
use App\Services\AI\Context\ViewContext;
use App\Services\AI\Prompt\Fragments\IntentFragment;
use App\Services\AI\Prompt\Fragments\PointContextFragment;
use App\Services\AI\Prompt\PromptContext;
use App\Services\AI\Prompt\PromptFragmentRegistry;

/*
| Handover 22, phase 2 — PointContext, its builder and its two fragments.
*/

beforeEach(function (): void {
    $this->user = User::factory()->create(['education_level' => EducationLevel::Advanced]);
    $this->heart = Organ::factory()->published()->create(['name' => 'Heart']);
    $this->heart->bodySystem->update(['name' => 'Cardiovascular system']);
    $this->ventricle = AnatomicalStructure::factory()->published()->for($this->heart)->create(['name' => 'Left Ventricle']);
    $this->ventricle->setTranslations('bn', ['name' => 'বাম নিলয়']);
    $this->lesson = Lesson::factory()->published()->for($this->heart)->create(['title' => 'Heart chambers']);
});

it('builds a point context from the resolved models, names in the locale', function (): void {
    $view = new ViewContext(nearestPreset: 'anterior', isolated: false, layer: 'solid', crossSection: false);

    $point = (new PointContextBuilder)->build(
        user: $this->user,
        structure: $this->ventricle,
        lesson: $this->lesson,
        view: $view,
        intent: TutorIntent::Connections,
        locale: 'bn',
    );

    expect($point->bodySystem)->toBe('Cardiovascular system')
        ->and($point->organName)->toBe('Heart')
        ->and($point->structureName)->toBe('বাম নিলয়')
        ->and($point->lessonTitle)->toBe('Heart chambers')
        ->and($point->view)->toBe($view)
        ->and($point->learnerLevel)->toBe('advanced')
        ->and($point->intent)->toBe(TutorIntent::Connections);
});

it('reads a validated view object with defaults', function (): void {
    $view = ViewContext::fromValidated(['isolated' => true, 'layer' => 'section', 'cross_section' => true]);

    expect($view->nearestPreset)->toBeNull()
        ->and($view->isolated)->toBeTrue()
        ->and($view->layer)->toBe('section')
        ->and($view->crossSection)->toBeTrue();
});

it('renders the point context and the intent through the registry', function (): void {
    $point = new PointContext(
        bodySystem: 'Cardiovascular system',
        organName: 'Heart',
        structureName: 'Left Ventricle',
        lessonTitle: null,
        view: null,
        learnerLevel: 'high_school',
        intent: TutorIntent::KeepHealthy,
    );

    $registry = new PromptFragmentRegistry([new PointContextFragment, new IntentFragment]);
    $text = $registry->render(new PromptContext(
        user: $this->user,
        task: TutorTask::Ask,
        locale: 'en',
        intent: 'keep_healthy',
        point: $point,
    ));

    expect($text)
        ->toContain('- Body system: Cardiovascular system')
        ->toContain('- Selected structure: Left Ventricle')
        ->toContain('- Learner level: high school')
        ->not->toContain('Current lesson')
        ->toContain('Educational only');
});

it('contributes nothing without a point context, for free questions or for hints', function (): void {
    $registry = new PromptFragmentRegistry([new PointContextFragment, new IntentFragment]);

    expect($registry->render(new PromptContext(user: $this->user, task: TutorTask::Ask, locale: 'en')))->toBe('')
        ->and($registry->render(new PromptContext(user: $this->user, task: TutorTask::Ask, locale: 'en', intent: 'free')))->toBe('')
        ->and($registry->render(new PromptContext(user: $this->user, task: TutorTask::Hint, locale: 'en', intent: 'function')))->toBe('');
});
