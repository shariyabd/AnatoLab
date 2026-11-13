<?php

declare(strict_types=1);

use App\Models\AnatomicalStructure;
use App\Models\ContentTranslation;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\User;
use App\Services\Admin\ContentTranslationService;
use App\Services\Anatomy\AnatomyService;
use App\Support\I18n\Locale;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
| The editors' Bangla tab (handover 19, lane C4).
|
| English stays the base columns; the tab reads and writes the Bangla
| translation of each record's main text fields through
| HasTranslations::setTranslation(), validated by the same FormRequests the
| English form uses. A blank Bangla field removes the translation, so readers
| fall back to the English.
*/

beforeEach(function (): void {
    Cache::flush();
    Storage::fake((string) config('anatomy.model_disk'));
    $this->admin = User::factory()->admin()->create();
    $this->organ = Organ::factory()->published()->create(['name' => 'Heart', 'tagline' => 'The pump']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function organPayload(Organ $organ, array $overrides = []): array
{
    return [
        'body_system_id' => $organ->body_system_id,
        'slug' => $organ->slug,
        'name' => $organ->name,
        'model_path' => $organ->model_path,
        'model_format' => $organ->model_format->value,
        'accent_color' => $organ->accent_color,
        ...$overrides,
    ];
}

it('shows the stored Bangla beside the English it translates', function (): void {
    $this->organ->setTranslation('bn', 'name', 'হৃৎপিণ্ড');

    $this->actingAs($this->admin)
        ->get("/admin/organs/{$this->organ->slug}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Organs/Edit')
            ->where('organ.name', 'Heart')
            ->where('translations.0.locale', 'bn')
            ->where('translations.0.fields.0', [
                'field' => 'name', 'source' => 'Heart', 'value' => 'হৃৎপিণ্ড', 'max' => 255, 'multiline' => false,
            ])
            ->where('translations.0.fields.1.field', 'tagline')
            ->where('translations.0.fields.1.source', 'The pump')
            ->where('translations.0.fields.1.value', ''));
});

it('saves the Bangla tab without touching the English base column', function (): void {
    $this->organ->setTranslation('bn', 'tagline', 'পুরোনো');

    $this->actingAs($this->admin)
        ->put("/admin/organs/{$this->organ->slug}", organPayload($this->organ, [
            'translations' => ['bn' => [
                'name' => '  হৃৎপিণ্ড ',
                'tagline' => '',
                'did_you_know' => 'এটি দিনে প্রায় এক লাখ বার স্পন্দিত হয়।',
            ]],
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $organ = $this->organ->fresh();

    expect($organ->name)->toBe('Heart')
        ->and($organ->translated('name', 'bn'))->toBe('হৃৎপিণ্ড')
        ->and($organ->translated('did_you_know', 'bn'))->toBe('এটি দিনে প্রায় এক লাখ বার স্পন্দিত হয়।')
        // Blank removed the row, so the reader falls back to the English.
        ->and($organ->translated('tagline', 'bn'))->toBe('The pump')
        ->and(ContentTranslation::query()->where('field', 'tagline')->exists())->toBeFalse();
});

it('reaches student pages at once: the organ cache is cleared on a translation write', function (): void {
    $anatomy = app(AnatomyService::class);
    expect($anatomy->findPublishedOrganBySlug($this->organ->slug, 'bn')?->translated('name', 'bn'))->toBe('Heart');

    $this->actingAs($this->admin)
        ->put("/admin/organs/{$this->organ->slug}", organPayload($this->organ, [
            'translations' => ['bn' => ['name' => 'হৃৎপিণ্ড']],
        ]))
        ->assertSessionHasNoErrors();

    expect($anatomy->findPublishedOrganBySlug($this->organ->slug, 'bn')?->translated('name', 'bn'))->toBe('হৃৎপিণ্ড');
});

it('leaves translations alone when the form sends none', function (): void {
    $this->organ->setTranslation('bn', 'name', 'হৃৎপিণ্ড');

    $this->actingAs($this->admin)
        ->put("/admin/organs/{$this->organ->slug}", organPayload($this->organ, ['name' => 'Heart (edited)']))
        ->assertSessionHasNoErrors();

    expect($this->organ->fresh()->translated('name', 'bn'))->toBe('হৃৎপিণ্ড');
});

it('validates the Bangla fields through the FormRequest', function (): void {
    $this->actingAs($this->admin)
        ->from("/admin/organs/{$this->organ->slug}/edit")
        ->put("/admin/organs/{$this->organ->slug}", organPayload($this->organ, [
            'translations' => ['bn' => ['name' => str_repeat('ক', 256), 'scientific_name' => 'x']],
        ]))
        ->assertSessionHasErrors(['translations.bn.name', 'translations.bn']);

    $this->actingAs($this->admin)
        ->put("/admin/organs/{$this->organ->slug}", organPayload($this->organ, [
            'translations' => ['en' => ['name' => 'Second English']],
        ]))
        ->assertSessionHasErrors(['translations']);

    expect(ContentTranslation::query()->count())->toBe(0);
});

it('names the fields in Bangla, with Bangla digits, for a Bangla admin', function (): void {
    $admin = User::factory()->admin()->create(['locale' => Locale::Bn]);
    $question = Question::factory()->create(['organ_id' => $this->organ->getKey(), 'type' => 'mcq']);

    $response = $this->actingAs($admin)
        ->from("/admin/questions/{$question->getKey()}/edit")
        ->put("/admin/questions/{$question->getKey()}", [
            'organ_id' => $this->organ->getKey(),
            'type' => 'mcq',
            'question' => $question->question,
            'difficulty' => 1,
            'options' => [
                ['value' => 'a', 'label' => 'Left', 'is_correct' => true],
                ['value' => 'b', 'label' => '', 'is_correct' => false],
            ],
            'translations' => ['bn' => ['question' => str_repeat('ক', 2001)]],
        ]);

    $errors = session('errors')->getBag('default');

    expect($errors->first('options.1.label'))->toContain('বিকল্প ২-এর লেখা')
        ->and($errors->first('translations.bn.question'))->toContain('বাংলা প্রশ্ন')
        ->and($errors->first('translations.bn.question'))->toContain('২০০০');

    $response->assertRedirect();
});

it('flashes the result in the admin’s language', function (): void {
    $admin = User::factory()->admin()->create(['locale' => Locale::Bn]);
    $this->organ->setTranslation('bn', 'name', 'হৃৎপিণ্ড');

    $this->actingAs($admin)
        ->patch("/admin/organs/{$this->organ->slug}/status", ['status' => 'draft'])
        ->assertSessionHas('success', '“হৃৎপিণ্ড” আবার খসড়ায় ফেরানো হয়েছে।');

    $this->actingAs($admin)
        ->put("/admin/organs/{$this->organ->slug}", organPayload($this->organ))
        ->assertSessionHas('success', 'সংরক্ষণ করা হয়েছে।');
});

it('keeps option labels across a save that recreates the options, keyed by option key', function (): void {
    $question = Question::factory()->create(['organ_id' => $this->organ->getKey(), 'type' => 'mcq']);
    $left = QuestionOption::factory()->for($question)->create(['value' => 'a', 'label' => 'Left ventricle', 'is_correct' => true]);
    QuestionOption::factory()->for($question)->create(['value' => 'b', 'label' => 'Right atrium', 'is_correct' => false]);
    $left->setTranslation('bn', 'label', 'বাম নিলয়');

    $this->actingAs($this->admin)
        ->get("/admin/questions/{$question->getKey()}/edit")
        ->assertInertia(fn (Assert $page) => $page
            ->where('translations.0.options', [
                ['value' => 'a', 'source' => 'Left ventricle', 'label' => 'বাম নিলয়'],
                ['value' => 'b', 'source' => 'Right atrium', 'label' => ''],
            ]));

    $this->actingAs($this->admin)
        ->put("/admin/questions/{$question->getKey()}", [
            'organ_id' => $this->organ->getKey(),
            'type' => 'mcq',
            'question' => $question->question,
            'difficulty' => 1,
            'options' => [
                ['value' => 'a', 'label' => 'Left ventricle', 'is_correct' => true],
                ['value' => 'b', 'label' => 'Right atrium', 'is_correct' => false],
            ],
            'translations' => ['bn' => [
                'question' => 'কোন প্রকোষ্ঠ দেহে রক্ত পাম্প করে?',
                'explanation' => '',
                'options' => ['a' => 'বাম নিলয়', 'b' => 'ডান অলিন্দ'],
            ]],
        ])
        ->assertSessionHasNoErrors();

    $options = $question->fresh()->options()->orderBy('value')->get();

    expect($options->map(fn (QuestionOption $option) => $option->translated('label', 'bn'))->all())
        ->toBe(['বাম নিলয়', 'ডান অলিন্দ'])
        ->and($question->fresh()->translated('question', 'bn'))->toBe('কোন প্রকোষ্ঠ দেহে রক্ত পাম্প করে?')
        // The rows of the options the save deleted are gone, not orphaned.
        ->and(ContentTranslation::query()
            ->where('translatable_type', (new QuestionOption)->getMorphClass())
            ->whereNotIn('translatable_id', QuestionOption::query()->select('id'))
            ->count())->toBe(0);
});

it('never puts an answer key in the Bangla tab', function (): void {
    $question = Question::factory()->create(['organ_id' => $this->organ->getKey(), 'type' => 'mcq']);
    QuestionOption::factory()->for($question)->create(['value' => 'a', 'is_correct' => true]);

    $payload = app(ContentTranslationService::class)->editorPayload(Question::class, $question, 'bn');

    expect(json_encode($payload, JSON_THROW_ON_ERROR))
        ->not->toContain('is_correct')
        ->not->toContain('isCorrect')
        ->not->toContain('correct');
});

it('edits a structure’s Bangla from the authoring page', function (): void {
    $structure = AnatomicalStructure::factory()->for($this->organ)->create(['name' => 'Left ventricle', 'slug' => 'left-ventricle']);
    $structure->setTranslation('bn', 'function', 'দেহে রক্ত পাঠায়।');

    $this->actingAs($this->admin)
        ->get("/admin/organs/{$this->organ->slug}/author")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where("translations.bn.{$structure->getKey()}.fields.2.field", 'function')
            ->where("translations.bn.{$structure->getKey()}.fields.2.value", 'দেহে রক্ত পাঠায়।'));

    $this->actingAs($this->admin)
        ->put("/admin/structures/{$structure->getKey()}", [
            'slug' => 'left-ventricle',
            'name' => 'Left ventricle',
            'difficulty' => 2,
            'translations' => ['bn' => ['name' => 'বাম নিলয়', 'location' => 'হৃৎপিণ্ডের বাম দিকে']],
        ])
        ->assertSessionHasNoErrors();

    $fresh = $structure->fresh();

    expect($fresh->name)->toBe('Left ventricle')
        ->and($fresh->translated('name', 'bn'))->toBe('বাম নিলয়')
        ->and($fresh->translated('location', 'bn'))->toBe('হৃৎপিণ্ডের বাম দিকে')
        ->and($fresh->translated('function', 'bn'))->toBe('দেহে রক্ত পাঠায়।');
});

it('edits a lesson’s Bangla and creates one with it', function (): void {
    $lesson = Lesson::factory()->for($this->organ)->create();

    $payload = [
        'organ_id' => $this->organ->getKey(),
        'slug' => $lesson->slug,
        'title' => $lesson->title,
        'objective' => 'Know the chambers',
        'difficulty' => 'beginner',
        'estimated_minutes' => 10,
        'content' => ['steps' => [['type' => 'explanation', 'title' => 'Intro', 'body' => 'Hello']]],
        'translations' => ['bn' => ['title' => 'হৃৎপিণ্ড পরিচিতি', 'objective' => 'প্রকোষ্ঠগুলো চিনুন']],
    ];

    $this->actingAs($this->admin)->put("/admin/lessons/{$lesson->slug}", $payload)->assertSessionHasNoErrors();

    expect($lesson->fresh()->translated('title', 'bn'))->toBe('হৃৎপিণ্ড পরিচিতি')
        ->and($lesson->fresh()->title)->toBe($lesson->title);

    $this->actingAs($this->admin)
        ->post('/admin/lessons', [...$payload, 'slug' => 'heart-new'])
        ->assertSessionHasNoErrors();

    expect(Lesson::query()->where('slug', 'heart-new')->sole()->translated('objective', 'bn'))->toBe('প্রকোষ্ঠগুলো চিনুন');
});

it('offers enum options with labels in the admin’s language', function (): void {
    $admin = User::factory()->admin()->create(['locale' => Locale::Bn]);

    $this->actingAs($admin)
        ->get('/admin/lessons/create')
        ->assertInertia(fn (Assert $page) => $page
            ->where('options.difficulties.0', ['value' => 'beginner', 'label' => 'প্রাথমিক'])
            ->where('translations.0.fields.0.value', ''));
});
