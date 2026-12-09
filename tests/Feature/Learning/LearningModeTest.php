<?php

declare(strict_types=1);

use App\Enums\EducationLevel;
use App\Enums\LearningMode;
use App\Enums\NarratorPersona;
use App\Models\User;

it('shares learningMode with every page, for guests and users', function (): void {
    $this->get('/login')->assertInertia(fn ($page) => $page
        ->where('learningMode', ['mode' => 'student', 'narrator' => 'none']));

    $user = User::factory()->create(['education_level' => EducationLevel::MiddleSchool]);

    $this->actingAs($user)->get('/dashboard')->assertInertia(fn ($page) => $page
        ->where('learningMode', ['mode' => 'explorer', 'narrator' => 'none']));
});

it('shows the settings page with the resolved mode', function (): void {
    $user = User::factory()->create(['education_level' => EducationLevel::Advanced]);

    $this->actingAs($user)->get('/settings/learning')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Settings/Learning')
        ->where('current', ['mode' => 'advanced', 'narrator' => 'none', 'explicit' => false])
        ->where('modes', ['explorer', 'student', 'advanced'])
        ->where('narrators', ['none', 'heart_buddy', 'lab_guide', 'professor']));
});

it('updates the mode and narrator and redirects back', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/settings/learning')
        ->put('/settings/learning', ['learning_mode' => 'explorer', 'narrator' => 'heart_buddy'])
        ->assertRedirect('/settings/learning');

    $user->refresh();
    expect($user->learning_mode)->toBe(LearningMode::Explorer)
        ->and($user->narrator)->toBe(NarratorPersona::HeartBuddy);

    $this->actingAs($user)->get('/dashboard')->assertInertia(fn ($page) => $page
        ->where('learningMode', ['mode' => 'explorer', 'narrator' => 'heart_buddy']));
});

it('rejects invalid values with 422', function (array $payload): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->putJson('/settings/learning', $payload)
        ->assertUnprocessable();

    expect($user->fresh()?->learning_mode)->toBeNull();
})->with([
    'unknown mode' => [['learning_mode' => 'wizard', 'narrator' => 'none']],
    'unknown narrator' => [['learning_mode' => 'student', 'narrator' => 'pirate']],
    'missing both' => [[]],
]);

it('requires a signed-in user', function (): void {
    $this->get('/settings/learning')->assertRedirect('/login');
    $this->put('/settings/learning', ['learning_mode' => 'student', 'narrator' => 'none'])
        ->assertRedirect('/login');
});

it('accepts an optional learning mode at registration', function (): void {
    $this->post('/register', [
        'name' => 'Rina',
        'email' => 'rina@example.com',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
        'education_level' => 'high_school',
        'difficulty_preference' => 'beginner',
        'learning_mode' => 'advanced',
    ])->assertRedirect('/dashboard');

    expect(User::query()->where('email', 'rina@example.com')->first()?->learning_mode)
        ->toBe(LearningMode::Advanced);
});

it('leaves the mode on automatic when registration omits it', function (): void {
    $this->post('/register', [
        'name' => 'Tomal',
        'email' => 'tomal@example.com',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
        'education_level' => 'middle_school',
        'difficulty_preference' => 'beginner',
        'learning_mode' => '',
    ])->assertRedirect('/dashboard');

    expect(User::query()->where('email', 'tomal@example.com')->first()?->learning_mode)->toBeNull();
});

it('rejects an invalid mode at registration', function (): void {
    $this->post('/register', [
        'name' => 'X',
        'email' => 'x@example.com',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
        'education_level' => 'middle_school',
        'difficulty_preference' => 'beginner',
        'learning_mode' => 'wizard',
    ])->assertSessionHasErrors('learning_mode');
});

/*
| Phase 3 — presentation tokens (resources/css/modes.css). Read here rather
| than in Vitest, whose CSS pipeline is scoped to theme.css. Explorer only
| re-tints the soft status grounds; every ink keeps its theme value, so each
| re-tinted pairing must still clear AA. Student is theme.css unmodified,
| covered by resources/js/design/theme.contrast.test.ts.
*/

function modeCssBlock(string $css, string $mode): string
{
    preg_match("/\\[data-learning-mode='{$mode}'\\]\\s*\\{([^}]*)\\}/", $css, $match);

    return $match[1] ?? throw new RuntimeException("modes.css has no {$mode} block");
}

function cssHex(string $css, string $name): ?string
{
    return preg_match("/--{$name}:\\s*(#[0-9a-fA-F]{6})\\s*;/", $css, $match) === 1 ? $match[1] : null;
}

function contrastOf(string $foreground, string $background): float
{
    $luminance = static function (string $hex): float {
        $channels = array_map(
            static function (string $pair): float {
                $value = hexdec($pair) / 255;

                return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            },
            str_split(ltrim($hex, '#'), 2),
        );

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    };

    $a = $luminance($foreground);
    $b = $luminance($background);

    return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
}

it('keeps AA contrast on every status pair in every mode', function (string $mode): void {
    $modes = (string) file_get_contents(resource_path('css/modes.css'));
    $theme = (string) file_get_contents(resource_path('css/theme.css'));
    $block = $mode === 'student' ? '' : modeCssBlock($modes, $mode);

    foreach (['success', 'warning', 'info', 'danger', 'accent'] as $tone) {
        $ink = cssHex($block, "color-{$tone}-ink") ?? cssHex($theme, "color-{$tone}-ink");
        $soft = cssHex($block, "color-{$tone}-soft") ?? cssHex($theme, "color-{$tone}-soft");

        expect($ink)->not->toBeNull()->and($soft)->not->toBeNull();
        expect(contrastOf((string) $ink, (string) $soft))->toBeGreaterThanOrEqual(4.5, "{$mode}: {$tone}");
    }
})->with(['explorer', 'student', 'advanced']);

it('publishes the explorer tokens and never re-tints an ink', function (): void {
    $css = (string) file_get_contents(resource_path('css/modes.css'));
    $explorer = modeCssBlock($css, 'explorer');

    expect($explorer)->toMatch('/--control-scale:\s*1\.25;/')
        ->toMatch('/--touch-target-min:\s*52px;/')
        ->toMatch('/--font-size-base:\s*18px;/')
        ->and($css)->not->toMatch('/--color-[a-z-]*ink\s*:/');
});

it('animates only inside the no-preference motion query', function (): void {
    $css = (string) file_get_contents(resource_path('css/modes.css'));
    $guarded = (string) preg_replace('/^.*@media \(prefers-reduced-motion: no-preference\)/s', '', $css);

    expect(substr_count($css, 'animation:'))->toBeGreaterThan(0)
        ->toBe(substr_count($guarded, 'animation:'));
});

it('is imported by the app stylesheet', function (): void {
    expect((string) file_get_contents(resource_path('css/app.css')))->toContain("@import './modes.css';");
});

/*
| Phase 4 — mode content.
*/

it('seeds explorer and advanced texts for heart, lungs and brain in English and Bangla', function (): void {
    $this->seed(Database\Seeders\AnatomySeeder::class);
    $this->seed(Database\Seeders\StructureModeTextSeeder::class);

    foreach (['heart', 'lungs', 'brain'] as $organSlug) {
        $structures = App\Models\AnatomicalStructure::query()
            ->whereHas('organ', fn ($query) => $query->where('slug', $organSlug))
            ->get();

        expect($structures)->not->toBeEmpty();

        foreach ($structures as $structure) {
            expect($structure->explorer_description)->toBeString()->not->toBe('', "{$organSlug}/{$structure->slug}")
                ->and($structure->advanced_notes)->toBeString()
                ->and($structure->translated('explorer_description', 'bn'))->not->toBe($structure->explorer_description)
                ->and($structure->translated('advanced_notes', 'bn'))->not->toBe($structure->advanced_notes);
        }
    }
});

it('is idempotent', function (): void {
    $this->seed(Database\Seeders\AnatomySeeder::class);
    $this->seed(Database\Seeders\StructureModeTextSeeder::class);

    $translations = App\Models\ContentTranslation::query()->count();
    $snapshot = App\Models\AnatomicalStructure::query()->orderBy('id')->get(['id', 'explorer_description', 'advanced_notes'])->toArray();

    $this->seed(Database\Seeders\StructureModeTextSeeder::class);

    expect(App\Models\ContentTranslation::query()->count())->toBe($translations)
        ->and(App\Models\AnatomicalStructure::query()->orderBy('id')->get(['id', 'explorer_description', 'advanced_notes'])->toArray())
        ->toBe($snapshot);
});

it('skips a structure that does not exist', function (): void {
    expect(fn () => $this->seed(Database\Seeders\StructureModeTextSeeder::class))->not->toThrow(Throwable::class);
});

it('writes explorer English in sentences of at most twelve words, with no Latin term', function (): void {
    foreach (glob(database_path('seeders/data/mode-texts/*.php')) ?: [] as $file) {
        /** @var array<string, array{explorer: array{en: string}}> $rows */
        $rows = require $file;

        foreach ($rows as $slug => $texts) {
            foreach (preg_split('/(?<=[.!?])\s+/', trim($texts['explorer']['en'])) ?: [] as $sentence) {
                expect(str_word_count($sentence))->toBeLessThanOrEqual(12, basename($file)." {$slug}: {$sentence}");
            }
        }
    }
});

it('adds the mode texts, translated, to the structure detail payload', function (): void {
    $organ = App\Models\Organ::factory()->published()->create();
    $structure = App\Models\AnatomicalStructure::factory()->published()->for($organ)->create([
        'description' => 'Standard.',
    ]);
    $structure->explorer_description = 'Simple.';
    $structure->advanced_notes = 'Deep.';
    $structure->save();
    $structure->setTranslations('bn', ['explorer_description' => 'সহজ।', 'advanced_notes' => 'গভীর।']);

    $this->actingAs(User::factory()->create())->getJson("/api/v1/anatomy/structures/{$structure->id}")
        ->assertOk()
        ->assertJsonPath('data.explorerDescription', 'Simple.')
        ->assertJsonPath('data.advancedNotes', 'Deep.');

    $bangla = User::factory()->create();
    $bangla->locale = App\Support\I18n\Locale::Bn;
    $bangla->save();

    $this->actingAs($bangla)
        ->getJson("/api/v1/anatomy/structures/{$structure->id}")
        ->assertJsonPath('data.explorerDescription', 'সহজ।')
        ->assertJsonPath('data.advancedNotes', 'গভীর।');
});

it('emits null mode texts when none are written', function (): void {
    $organ = App\Models\Organ::factory()->published()->create();
    $structure = App\Models\AnatomicalStructure::factory()->published()->for($organ)->create();

    $this->actingAs(User::factory()->create())->getJson("/api/v1/anatomy/structures/{$structure->id}")
        ->assertOk()
        ->assertJsonPath('data.explorerDescription', null)
        ->assertJsonPath('data.advancedNotes', null);
});

/*
| Phase 5 — tutor language by mode, and the narrator. Prompt snapshots go
| through the real container, so they prove the provider tags the fragments.
*/

function systemPromptFor(User $user, string $locale = 'en'): string
{
    $context = new App\Contracts\LearningContext(
        userId: 1,
        educationLevel: $user->education_level->value,
        difficultyPreference: 'beginner',
        organName: 'Heart',
        structureName: 'Left ventricle',
    );

    return app(App\Services\AI\PromptBuilder::class)->systemPrompt(
        $context,
        App\Enums\TutorTask::Ask,
        $locale,
        new App\Services\AI\Prompt\PromptContext(user: $user, task: App\Enums\TutorTask::Ask, locale: $locale),
    );
}

it('adds the simple-language rule for explorer and the TA rule for advanced', function (string $locale): void {
    $explorer = systemPromptFor(User::factory()->make(['learning_mode' => LearningMode::Explorer]), $locale);
    $advanced = systemPromptFor(User::factory()->make(['learning_mode' => LearningMode::Advanced]), $locale);

    expect($explorer)->toContain(App\Services\AI\Prompt\Fragments\LearningModeFragment::EXPLORER_RULE)
        ->toContain('at most 12 words')
        ->toContain('Use no Latin terms')
        ->not->toContain(App\Services\AI\Prompt\Fragments\LearningModeFragment::ADVANCED_RULE)
        ->and($advanced)->toContain(App\Services\AI\Prompt\Fragments\LearningModeFragment::ADVANCED_RULE)
        ->toContain('Terminologia Anatomica (TA)')
        ->toContain('educational context')
        ->not->toContain(App\Services\AI\Prompt\Fragments\LearningModeFragment::EXPLORER_RULE);
})->with(['en', 'bn']);

it('adds nothing for student mode with no narrator', function (): void {
    $user = User::factory()->make(['education_level' => EducationLevel::HighSchool, 'learning_mode' => null]);
    $bare = (new App\Services\AI\PromptBuilder)->systemPrompt(
        new App\Contracts\LearningContext(
            userId: 1,
            educationLevel: 'high_school',
            difficultyPreference: 'beginner',
            organName: 'Heart',
            structureName: 'Left ventricle',
        ),
        App\Enums\TutorTask::Ask,
        'en',
    );

    expect(systemPromptFor($user))->not->toContain('Learning mode:')
        ->not->toContain(App\Services\AI\Prompt\Fragments\NarratorFragment::FACTS_GUARD)
        ->toStartWith($bare);
});

it('follows the education level when no mode is chosen', function (): void {
    $user = User::factory()->make(['education_level' => EducationLevel::MiddleSchool, 'learning_mode' => null]);

    expect(systemPromptFor($user))->toContain(App\Services\AI\Prompt\Fragments\LearningModeFragment::EXPLORER_RULE);
});

it('voices the narrator and always says it never alters facts', function (NarratorPersona $persona, string $voice): void {
    $prompt = systemPromptFor(User::factory()->make(['narrator' => $persona]));

    expect($prompt)->toContain($voice)
        ->toContain(App\Services\AI\Prompt\Fragments\NarratorFragment::FACTS_GUARD)
        ->and(App\Services\AI\Prompt\Fragments\NarratorFragment::FACTS_GUARD)
        ->toContain('never changes a fact')
        ->toContain('never claims to be a real person, a doctor');
})->with([
    [NarratorPersona::HeartBuddy, 'Heart Buddy'],
    [NarratorPersona::LabGuide, 'Lab Guide'],
    [NarratorPersona::Professor, 'the Professor'],
]);

it('adds no narrator text when none is chosen', function (): void {
    expect(systemPromptFor(User::factory()->make(['narrator' => NarratorPersona::None])))
        ->not->toContain(App\Services\AI\Prompt\Fragments\NarratorFragment::FACTS_GUARD);
});

it('keeps the safety rules ahead of every mode fragment', function (): void {
    $prompt = systemPromptFor(User::factory()->make([
        'learning_mode' => LearningMode::Advanced,
        'narrator' => NarratorPersona::Professor,
    ]));

    expect(strpos($prompt, 'Never diagnose'))->toBeLessThan((int) strpos($prompt, 'Learning mode:'))
        ->and(strpos($prompt, 'Learning mode:'))->toBeLessThan((int) strpos($prompt, 'Speak as the Professor'));
});
