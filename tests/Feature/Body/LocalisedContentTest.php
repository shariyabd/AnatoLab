<?php

declare(strict_types=1);

use App\Models\ContentTranslation;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Support\BodyContentFixture;
use Tests\Support\TsContract;

/*
| Handover 19 (C2–C4): the story endpoint, Explore's new props, and every
| student-facing payload in the request's locale — Bangla with an English
| fallback, one translation query per payload rather than one per row, and
| still no answer key.
*/

beforeEach(function (): void {
    $this->fixture = new BodyContentFixture;
    BodyContentFixture::draftStomach();
    $this->fixture->withShippedOrgan('stomach')
        ->withModel('stomach')
        ->withManifest([BodyContentFixture::stomachManifestRow()]);
    $this->fixture->seeder()->run();

    $this->actingAs(User::factory()->create());
});

afterEach(function (): void {
    $this->fixture->cleanUp();
});

/**
 * Run a request and count the queries that read content_translations.
 *
 * @return array{0: Illuminate\Testing\TestResponse<Symfony\Component\HttpFoundation\Response>, 1: int, 2: int}
 */
function countingTranslationQueries(callable $request): array
{
    $translationQueries = 0;
    $allQueries = 0;

    DB::listen(function ($query) use (&$translationQueries, &$allQueries): void {
        $allQueries++;

        if (str_contains($query->sql, 'content_translations')) {
            $translationQueries++;
        }
    });

    $response = $request();

    return [$response, $translationQueries, $allQueries];
}

describe('GET /api/v1/organs/{slug}/story', function (): void {
    it('requires a login', function (): void {
        auth()->logout();

        $this->getJson('/api/v1/organs/stomach/story')->assertUnauthorized();
    });

    it('serves the story and conditions in English', function (): void {
        $this->getJson('/api/v1/organs/stomach/story')
            ->assertOk()
            ->assertJsonPath('data.organ.slug', 'stomach')
            ->assertJsonPath('data.organ.name', 'Stomach')
            ->assertJsonCount(5, 'data.story.needs')
            ->assertJsonCount(5, 'data.story.harms')
            ->assertJsonPath('data.story.needs.0.icon', 'clock')
            ->assertJsonPath('data.story.communication.0.channel', 'nerve')
            ->assertJsonPath('data.story.communication.0.organ', 'brain')
            ->assertJsonPath('data.story.dailyNumbers.0.value', 'About 2 litres a day')
            ->assertJsonCount(4, 'data.conditions')
            ->assertJsonPath('data.conditions.0.slug', 'gastritis')
            ->assertJsonPath('data.conditions.0.visualPreset', 'inflammation')
            ->assertJsonPath('data.conditions.0.category', 'lifestyle')
            ->assertJsonPath('data.conditions.1.targetStructure', 'stomach__body')
            ->assertJsonPath('data.conditions.1.illustrative', true);
    });

    it('serves it in Bangla, keeping icons, channels and presets English', function (): void {
        $this->withHeader('Accept-Language', 'bn')
            ->getJson('/api/v1/organs/stomach/story')
            ->assertOk()
            ->assertJsonPath('data.organ.name', 'পাকস্থলী')
            ->assertJsonPath('data.story.needs.0.title', 'নিয়মিত খাবার')
            ->assertJsonPath('data.story.needs.0.icon', 'clock')
            ->assertJsonPath('data.story.communication.0.partner', 'মস্তিষ্ক')
            ->assertJsonPath('data.story.communication.0.channel', 'nerve')
            ->assertJsonPath('data.conditions.0.name', 'গ্যাস্ট্রাইটিস')
            ->assertJsonPath('data.conditions.0.visualPreset', 'inflammation')
            ->assertJsonPath('data.conditions.0.causes.0', 'হেলিকোব্যাক্টর পাইলোরি সংক্রমণ');
    });

    it('falls back to English for a field nobody translated', function (): void {
        ContentTranslation::query()->where('field', 'narration')->delete();

        $narration = $this->withHeader('Accept-Language', 'bn')
            ->getJson('/api/v1/organs/stomach/story')
            ->assertOk()
            ->json('data.story.narration');

        expect($narration)->toStartWith('I am your stomach');
    });

    it('matches the BodyStoryPayload type the frontend codes against', function (): void {
        $payload = $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/organs/stomach/story')->assertOk()->json('data');
        $ts = TsContract::load('resources/js/types/body.ts');

        expect($ts->violations('BodyStoryPayload', $payload))->toBe([])
            ->and($ts->violations('OrganStoryDto', $payload['story']))->toBe([]);

        foreach ($payload['conditions'] as $index => $condition) {
            expect($ts->violations('OrganConditionDto', $condition, "\$.conditions.{$index}"))->toBe([]);
        }
    });

    it('404s for a draft organ and for an unknown slug', function (): void {
        Organ::factory()->create(['slug' => 'spleen']);

        $this->getJson('/api/v1/organs/spleen/story')->assertNotFound();
        $this->getJson('/api/v1/organs/nothing-here/story')->assertNotFound();
    });

    it('never serves an unpublished condition, in either language', function (): void {
        $hidden = App\Models\OrganCondition::query()
            ->whereHas('organ', static fn ($query) => $query->where('slug', 'stomach'))
            ->firstOrFail();
        $hidden->forceFill(['is_published' => false])->save();

        foreach (['en', 'bn'] as $locale) {
            $slugs = collect($this->withHeader('Accept-Language', $locale)
                ->getJson('/api/v1/organs/stomach/story')
                ->assertOk()
                ->json('data.conditions'))->pluck('slug');

            expect($slugs)->not->toContain($hidden->slug)->and($slugs)->not->toBeEmpty();
        }
    });

    it('loads translations in one query', function (): void {
        [$response, $translationQueries] = countingTranslationQueries(
            fn () => $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/organs/stomach/story'),
        );

        $response->assertOk();
        // One for the cached organ graph, one for story + conditions.
        expect($translationQueries)->toBeLessThanOrEqual(2);
    });
});

describe('Explore', function (): void {
    it('shares the organ, its story and its conditions in the request locale', function (): void {
        $this->withHeader('Accept-Language', 'bn')
            ->get('/explore/stomach')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Explore')
                ->where('organ.name', 'পাকস্থলী')
                ->where('organ.structures.0.name', fn (string $name): bool => preg_match('/\p{Bengali}/u', $name) === 1)
                ->where('story.howItWorks', fn (string $text): bool => str_starts_with($text, 'খাবার কার্ডিয়া'))
                ->has('conditions', 4)
                ->where('conditions.2.visualPreset', 'tumour-mass'));
    });

    it('keeps English and Bangla apart in the organ cache', function (): void {
        $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/anatomy/organs/stomach')
            ->assertJsonPath('data.name', 'পাকস্থলী');

        $this->withHeader('Accept-Language', 'en')->getJson('/api/v1/anatomy/organs/stomach')
            ->assertJsonPath('data.name', 'Stomach')
            ->assertJsonPath('data.structures.0.name', fn (string $name): bool => preg_match('/\p{Bengali}/u', $name) === 0);
    });

    it('does not query translations per structure', function (): void {
        [$response, $translationQueries] = countingTranslationQueries(
            fn () => $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/anatomy/organs/stomach'),
        );

        $response->assertOk()->assertJsonCount(8, 'data.structures');
        expect($translationQueries)->toBe(1);

        // Warm cache: the Bangla graph is cached with its translations.
        [, $warm] = countingTranslationQueries(
            fn () => $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/anatomy/organs/stomach'),
        );

        expect($warm)->toBe(0);
    });

    it('costs no translation query at all in English', function (): void {
        [, $translationQueries] = countingTranslationQueries(
            fn () => $this->getJson('/api/v1/anatomy/organs/stomach'),
        );

        expect($translationQueries)->toBe(0);
    });
});

describe('quizzes', function (): void {
    it('serves the quiz in Bangla with one translation query per graph and no answer key', function (): void {
        [$response, $translationQueries] = countingTranslationQueries(
            fn () => $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/quizzes/stomach'),
        );

        $payload = $response->assertOk()
            ->assertJsonPath('data.title', 'পাকস্থলী কুইজ')
            ->json();

        expect($translationQueries)->toBeLessThanOrEqual(2)
            ->and($payload)->toCarryNoAnswerKey();

        $encoded = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        expect($encoded)->not->toContain('rubric')
            ->and($encoded)->not->toContain('লবণাম্ল')
            ->and($encoded)->not->toContain('explanation')
            ->and($encoded)->toContain('পাকস্থলীর আস্তরণের কোন কোষ হাইড্রোক্লোরিক অ্যাসিড নিঃসরণ করে?')
            ->and($encoded)->toContain('প্যারাইটাল কোষ');
    });

    it('serves a Bangla hint and falls back to the English one', function (): void {
        $response = $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/quizzes/stomach')->assertOk();
        $questions = collect($response->json('data.questions'));

        $fundus = Question::query()->where('metadata->key', 'stomach.spatial.fundus')->sole();

        expect($questions->firstWhere('id', (string) $fundus->id)['hint'])->toBe('পাকস্থলীর একেবারে ওপরের দিকে দেখুন।');
    });

    it('grades a Bangla short answer against the Bangla rubric and explains in Bangla', function (): void {
        $question = Question::query()->where('metadata->key', 'stomach.short.acid')->sole();

        $this->withHeader('Accept-Language', 'bn')
            ->postJson('/api/v1/quizzes/stomach/attempt', [
                'questionId' => $question->id,
                'answerText' => 'হাইড্রোক্লোরিক অ্যাসিড।',
            ])
            ->assertOk()
            ->assertJsonPath('data.isCorrect', true)
            ->assertJsonPath('data.explanation', 'হাইড্রোক্লোরিক অ্যাসিড (HCl), যা প্যারাইটাল কোষ তৈরি করে।');
    });

    it('still accepts the English term from a Bangla reader, and rejects a wrong Bangla answer', function (): void {
        $question = Question::query()->where('metadata->key', 'stomach.short.acid')->sole();

        $this->withHeader('Accept-Language', 'bn')
            ->postJson('/api/v1/quizzes/stomach/attempt', ['questionId' => $question->id, 'answerText' => 'HCl'])
            ->assertJsonPath('data.isCorrect', true);

        $this->withHeader('Accept-Language', 'bn')
            ->postJson('/api/v1/quizzes/stomach/attempt', ['questionId' => $question->id, 'answerText' => 'সালফিউরিক অ্যাসিড'])
            ->assertJsonPath('data.isCorrect', false);
    });
});

describe('lessons', function (): void {
    it('serves lesson steps in Bangla with English structure and answer-free checks', function (): void {
        [$response, $translationQueries] = countingTranslationQueries(
            fn () => $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/lessons/stomach-regions-and-a-meal'),
        );

        $response->assertOk()
            ->assertJsonPath('data.title', 'পাকস্থলী: খাবার কোথায় যায়')
            ->assertJsonPath('data.steps.1.title', 'পাকস্থলীর ওপরের অংশ খুঁজুন')
            ->assertJsonPath('data.steps.1.type', 'exploration')
            ->assertJsonPath('data.steps.1.payload.structures', ['cardia', 'fundus', 'body'])
            ->assertJsonPath('data.steps.5.payload.prompt', 'পাকস্থলীর কোন অংশ নিয়ন্ত্রণ করে কাইম কত দ্রুত ডিওডেনামে যাবে?')
            ->assertJsonPath('data.steps.5.payload.reference', 'stomach-regions-and-a-meal.pylorus')
            ->assertJsonPath('data.organ.name', 'পাকস্থলী');

        $labels = collect($response->json('data.steps.5.payload.options'))->pluck('label')->all();

        expect($labels)->toContain('পাইলোরাস')
            ->and($response->json())->toCarryNoAnswerKey()
            ->and($translationQueries)->toBeLessThanOrEqual(3);
    });

    it('grades a knowledge check and explains it in Bangla', function (): void {
        $lesson = Lesson::query()->where('slug', 'stomach-regions-and-a-meal')->sole();
        $question = Question::query()->where('lesson_id', $lesson->id)->where('metadata->reference', 'stomach-regions-and-a-meal.pylorus')->sole();
        $right = $question->options()->where('value', 'pylorus')->sole();

        $this->withHeader('Accept-Language', 'bn')
            ->postJson("/api/v1/lessons/{$lesson->slug}/steps/5/check", ['option' => $right->id])
            ->assertOk()
            ->assertJsonPath('data.wasCorrect', true)
            ->assertJsonPath('data.correctLabel', 'পাইলোরাস')
            ->assertJsonPath('data.explanation', fn (string $text): bool => str_starts_with($text, 'পাইলোরাস বৃত্তাকার'));
    });
});

describe('search', function (): void {
    it('finds an organ by its Bangla name and titles it in Bangla', function (): void {
        $results = $this->withHeader('Accept-Language', 'bn')
            ->getJson('/api/v1/search?q='.urlencode('পাকস্থ'))
            ->assertOk()
            ->json('data');

        $titles = collect($results)->pluck('title')->all();

        expect($titles)->toContain('পাকস্থলী')
            ->and($titles)->toContain('পাকস্থলী কুইজ');
    });

    it('still finds the English name for a Bangla reader', function (): void {
        $titles = collect($this->withHeader('Accept-Language', 'bn')
            ->getJson('/api/v1/search?q=fundus')
            ->json('data'))->pluck('title')->all();

        expect($titles)->toContain('ফান্ডাস');
    });

    it('does not match Bangla text in English', function (): void {
        $results = $this->getJson('/api/v1/search?q='.urlencode('পাকস্থ'))->assertOk()->json('data');

        expect($results)->toBe([]);
    });
});
