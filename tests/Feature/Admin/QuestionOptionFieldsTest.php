<?php

declare(strict_types=1);

use App\Models\Organ;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/*
| `question_options.label` is the text a student reads (500 chars) and
| `value` its short stable key (32). The admin form used to validate them the
| other way round: `label` max 8, so every seeded or AI-written option failed
| on save, and a new admin question showed students "A" as the answer text.
*/

beforeEach(function (): void {
    Cache::flush();
    $this->admin = User::factory()->admin()->create();
    $this->organ = Organ::factory()->published()->create();
});

it('stores the option text as the label and the short key as the value', function (): void {
    $this->actingAs($this->admin)->post('/admin/questions', [
        'organ_id' => $this->organ->getKey(),
        'type' => 'mcq',
        'question' => 'Which chamber pumps oxygenated blood to the body?',
        'difficulty' => 2,
        'options' => [
            ['value' => 'a', 'label' => 'The left ventricle, through the aortic valve', 'is_correct' => true],
            ['value' => 'b', 'label' => 'The right atrium', 'is_correct' => false],
        ],
    ])->assertSessionHasNoErrors()->assertRedirect();

    $options = Question::query()->latest('id')->firstOrFail()->options()->orderBy('value')->get();

    expect($options->pluck('label')->all())
        ->toBe(['The left ventricle, through the aortic valve', 'The right atrium'])
        ->and($options->pluck('value')->all())->toBe(['a', 'b']);
});

it('saves an existing question whose option text is longer than eight characters', function (): void {
    $question = Question::factory()->create(['organ_id' => $this->organ->getKey(), 'type' => 'mcq']);
    QuestionOption::factory()->for($question)->create(['value' => 'left-atrium', 'label' => 'The left atrium', 'is_correct' => true]);
    QuestionOption::factory()->for($question)->create(['value' => 'aorta', 'label' => 'The aorta', 'is_correct' => false]);

    $this->actingAs($this->admin)->put("/admin/questions/{$question->getKey()}", [
        'organ_id' => $this->organ->getKey(),
        'type' => 'mcq',
        'question' => $question->question,
        'difficulty' => 1,
        'options' => [
            ['value' => 'left-atrium', 'label' => 'The left atrium', 'is_correct' => true],
            ['value' => 'aorta', 'label' => 'The aorta', 'is_correct' => false],
        ],
    ])->assertSessionHasNoErrors();
});

it('rejects two options with the same key', function (): void {
    $this->actingAs($this->admin)->post('/admin/questions', [
        'organ_id' => $this->organ->getKey(),
        'type' => 'mcq',
        'question' => 'Duplicate keys?',
        'difficulty' => 1,
        'options' => [
            ['value' => 'a', 'label' => 'One', 'is_correct' => true],
            ['value' => 'a', 'label' => 'Two', 'is_correct' => false],
        ],
    ])->assertSessionHasErrors('options.0.value');
});
