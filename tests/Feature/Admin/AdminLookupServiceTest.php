<?php

declare(strict_types=1);

use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
use App\Models\Organ;
use App\Models\Question;
use App\Services\Admin\AdminLookupService;

/*
| The admin form pickers and dashboard badge, moved out of the controllers
| (invariant 7). The shapes here are the Inertia props the pages already read.
*/

beforeEach(function (): void {
    $this->lookups = app(AdminLookupService::class);
});

it('lists every organ by name, draft or published, as string-id options', function (): void {
    $system = BodySystem::factory()->create();
    $kidney = Organ::factory()->for($system)->create(['name' => 'Kidney']);
    $heart = Organ::factory()->for($system)->published()->create(['name' => 'Heart']);

    expect($this->lookups->organOptions())->toBe([
        ['id' => (string) $heart->id, 'name' => 'Heart'],
        ['id' => (string) $kidney->id, 'name' => 'Kidney'],
    ]);
});

it('lists every body system by name as string-id options', function (): void {
    $renal = BodySystem::factory()->create(['name' => 'Renal']);
    $cardio = BodySystem::factory()->create(['name' => 'Cardiovascular']);

    expect($this->lookups->bodySystemOptions())->toBe([
        ['id' => (string) $cardio->id, 'name' => 'Cardiovascular'],
        ['id' => (string) $renal->id, 'name' => 'Renal'],
    ]);
});

it('names picker options in the admin\'s language, falling back to the base name', function (): void {
    $system = BodySystem::factory()->create(['name' => 'Cardiovascular']);
    $system->setTranslation('bn', 'name', 'রক্তসংবহনতন্ত্র');
    $heart = Organ::factory()->for($system)->create(['name' => 'Heart']);
    $heart->setTranslation('bn', 'name', 'হৃৎপিণ্ড');
    $aorta = AnatomicalStructure::factory()->for($heart)->create(['name' => 'Aorta']);
    $aorta->setTranslation('bn', 'name', 'মহাধমনি');
    $kidney = Organ::factory()->for($system)->create(['name' => 'Kidney']);

    expect($this->lookups->organOptions('bn'))->toBe([
        ['id' => (string) $kidney->id, 'name' => 'Kidney'],
        ['id' => (string) $heart->id, 'name' => 'হৃৎপিণ্ড'],
    ])
        ->and($this->lookups->bodySystemOptions('bn')[0]['name'])->toBe('রক্তসংবহনতন্ত্র')
        ->and($this->lookups->structureOptions('bn')[0]['name'])->toBe('মহাধমনি')
        ->and($this->lookups->organOptions('en')[0]['name'])->toBe('Heart');
});

it('returns empty option lists when there is nothing to pick', function (): void {
    expect($this->lookups->organOptions())->toBe([])
        ->and($this->lookups->bodySystemOptions())->toBe([]);
});

it('counts only AI-generated questions that are in review', function (): void {
    Question::factory()->inReview()->generatedByAi()->count(2)->create();
    Question::factory()->inReview()->create();
    Question::factory()->published()->generatedByAi()->create();
    Question::factory()->generatedByAi()->create();

    expect($this->lookups->questionsAwaitingReviewCount())->toBe(2);
});

it('loads the body system and structure count onto an organ for editing', function (): void {
    $organ = Organ::factory()->create();

    $loaded = $this->lookups->loadOrganForEdit(Organ::query()->findOrFail($organ->id));

    expect($loaded->relationLoaded('bodySystem'))->toBeTrue()
        ->and($loaded->structures_count)->toBe(0);
});
