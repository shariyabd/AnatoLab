<?php

declare(strict_types=1);

use App\Enums\QuestionStatus;
use App\Models\Organ;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/*
| The review queue says who an AI practice question was generated for
| (handover 18, W2-PAGES-A). AdminQuestionResource resolves
| `metadata.generated_for_user_id` to a name; anything else is null.
*/

beforeEach(function (): void {
    Cache::flush();

    $this->admin = User::factory()->admin()->create();
    $this->organ = Organ::factory()->published()->create();
});

it('names the student an AI practice question was generated for', function (): void {
    $student = User::factory()->create(['name' => 'Ada Student']);

    Question::factory()->for($this->organ)->generatedByAi()->create([
        'status' => QuestionStatus::Review,
        'metadata' => ['generated_for_user_id' => $student->id],
    ]);

    $props = $this->actingAs($this->admin)
        ->get('/admin/questions/review')
        ->assertOk()
        ->viewData('page')['props'];

    expect($props['questions']['data'][0]['generatedByAi'])->toBeTrue()
        ->and($props['questions']['data'][0]['generatedFor'])
        ->toBe(['id' => (string) $student->id, 'name' => 'Ada Student']);
});

it('is null when the question was not generated for anyone', function (): void {
    Question::factory()->for($this->organ)->generatedByAi()->create([
        'status' => QuestionStatus::Review,
    ]);

    $props = $this->actingAs($this->admin)
        ->get('/admin/questions/review')
        ->viewData('page')['props'];

    expect($props['questions']['data'][0]['generatedFor'])->toBeNull();
});

it('is null when the recorded user no longer exists', function (): void {
    Question::factory()->for($this->organ)->generatedByAi()->create([
        'status' => QuestionStatus::Review,
        'metadata' => ['generated_for_user_id' => 999_999],
    ]);

    $props = $this->actingAs($this->admin)
        ->get('/admin/questions/review')
        ->viewData('page')['props'];

    expect($props['questions']['data'][0]['generatedFor'])->toBeNull();
});
