<?php

declare(strict_types=1);

use App\Models\Organ;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tests\Support\BodyContentFixture;

/*
| Handover 19, lane B-EXPLORE-HEALTH: the Explore page's `story` and
| `conditions` props as the Body story and Health tabs consume them — every
| key the tabs read, translated prose in Bangla with identifiers left alone,
| a partial reload that carries both with the organ, and no answer key
| anywhere in the page, in either language (invariant 4).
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

/** Every key, at any depth, of a decoded payload. */
function exploreKeysOf(mixed $value): array
{
    if (! is_array($value)) {
        return [];
    }

    $keys = [];

    foreach ($value as $key => $child) {
        if (is_string($key)) {
            $keys[] = $key;
        }

        array_push($keys, ...exploreKeysOf($child));
    }

    return $keys;
}

/** The Inertia page object for a visit, props included. */
function explorePage(Tests\TestCase $test, string $url, string $locale = 'en'): array
{
    $response = $test->withHeader('Accept-Language', $locale)->get($url)->assertOk();

    /** @var array<string, mixed> $page */
    $page = $response->viewData('page');

    return $page;
}

it('gives the Body story tab every field it reads', function (): void {
    $this->get('/explore/stomach')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Explore')
            ->has('story', fn (AssertableInertia $story) => $story
                ->whereType('howItWorks', 'string')
                ->whereType('narration', 'string')
                ->has('needs.0', fn (AssertableInertia $card) => $card->hasAll(['icon', 'title', 'detail']))
                ->has('harms.0', fn (AssertableInertia $card) => $card->hasAll(['icon', 'title', 'detail']))
                ->has('communication.0', fn (AssertableInertia $link) => $link
                    ->hasAll(['partner', 'organ', 'channel', 'message'])
                    ->where('channel', fn (string $channel): bool => in_array($channel, ['nerve', 'hormone', 'blood', 'lymph', 'mechanical'], true)))
                ->has('dailyNumbers.0', fn (AssertableInertia $number) => $number->hasAll(['label', 'value']))
            )
        );
});

it('gives the Health tab every field it reads, each condition marked illustrative', function (): void {
    $this->get('/explore/stomach')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('conditions', 4)
            ->has('conditions.0', fn (AssertableInertia $condition) => $condition
                ->hasAll(['slug', 'name', 'category', 'visualPreset', 'intensity', 'targetStructure', 'summary', 'causes', 'signs', 'prevention'])
                ->where('illustrative', true)
                ->where('intensity', fn (float|int $value): bool => $value >= 0 && $value <= 1)
            )
        );
});

it('translates the prose into Bangla and leaves every identifier as it is', function (): void {
    $english = explorePage($this, '/explore/stomach')['props'];
    $bangla = explorePage($this, '/explore/stomach', 'bn')['props'];

    $bengali = fn (string $text): bool => preg_match('/\p{Bengali}/u', $text) === 1;

    expect($bengali($bangla['story']['narration']))->toBeTrue()
        ->and($bengali($bangla['story']['needs'][0]['title']))->toBeTrue()
        ->and($bengali($bangla['story']['communication'][0]['message']))->toBeTrue()
        ->and($bengali($bangla['conditions'][0]['name']))->toBeTrue()
        ->and($bengali($bangla['conditions'][0]['summary']))->toBeTrue()
        ->and($bengali($bangla['conditions'][0]['causes'][0]))->toBeTrue()
        ->and($bengali($bangla['conditions'][0]['prevention'][0]))->toBeTrue();

    // What the viewer and the partner links act on never changes with the language.
    foreach ($english['conditions'] as $index => $condition) {
        expect($bangla['conditions'][$index]['slug'])->toBe($condition['slug'])
            ->and($bangla['conditions'][$index]['visualPreset'])->toBe($condition['visualPreset'])
            ->and($bangla['conditions'][$index]['targetStructure'])->toBe($condition['targetStructure'])
            ->and($bangla['conditions'][$index]['category'])->toBe($condition['category'])
            ->and($bangla['conditions'][$index]['intensity'])->toBe($condition['intensity']);
    }

    foreach ($english['story']['communication'] as $index => $link) {
        expect($bangla['story']['communication'][$index]['channel'])->toBe($link['channel'])
            ->and($bangla['story']['communication'][$index]['organ'])->toBe($link['organ']);
    }

    foreach (['needs', 'harms'] as $list) {
        foreach ($english['story'][$list] as $index => $card) {
            expect($bangla['story'][$list][$index]['icon'])->toBe($card['icon']);
        }
    }
});

it('sends the page chrome in Bangla, explore and health catalogs included', function (): void {
    $messages = explorePage($this, '/explore/stomach', 'bn')['props']['messages'];

    expect($messages['explore.tabs.story'])->toBe('দেহের গল্প')
        ->and($messages['explore.tabs.health'])->toBe('স্বাস্থ্য')
        ->and($messages['health.illustrative_title'])->toBe('প্রতীকী চিত্রায়ণ')
        ->and($messages['explore.story.speak'])->toContain('{organ}');
});

it('has a Bangla string for every explore and health key', function (): void {
    foreach (['explore', 'health'] as $namespace) {
        $flatten = function (array $tree, string $prefix = '') use (&$flatten): array {
            $out = [];

            foreach ($tree as $key => $value) {
                $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
                $out += is_array($value) ? $flatten($value, $path) : [$path => $value];
            }

            return $out;
        };

        $english = $flatten(json_decode((string) file_get_contents(lang_path("en/ui/{$namespace}.json")), true, 512, JSON_THROW_ON_ERROR));
        $bangla = $flatten(json_decode((string) file_get_contents(lang_path("bn/ui/{$namespace}.json")), true, 512, JSON_THROW_ON_ERROR));

        foreach ($english as $key => $value) {
            expect($bangla)->toHaveKey($key);
            expect(trim((string) $bangla[$key]))->not->toBe('', "{$namespace}.{$key} is untranslated");
        }
    }
});

it('switches the story and conditions with the organ in a partial reload', function (): void {
    $version = explorePage($this, '/explore/stomach')['version'];

    $response = $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) $version,
        'X-Inertia-Partial-Component' => 'Explore',
        'X-Inertia-Partial-Data' => 'organ,comingSoon,pathways,story,conditions',
    ])->get('/explore/stomach')->assertOk();

    $props = $response->json('props');

    expect($props)->toHaveKeys(['organ', 'story', 'conditions'])
        ->and($props)->not->toHaveKey('organs')
        ->and($props['story'])->not->toBeNull()
        ->and($props['conditions'])->toHaveCount(4);
});

it('sends no story and no conditions for an organ nobody has written them for', function (): void {
    $organ = Organ::factory()->published()->create();

    $this->get("/explore/{$organ->slug}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('story', null)
            ->has('conditions', 0)
        );
});

it('never sends an answer key to the page, in English or in Bangla', function (string $locale): void {
    $props = explorePage($this, '/explore/stomach', $locale)['props'];
    unset($props['messages']);

    $keys = array_map('strtolower', exploreKeysOf($props));

    foreach (['is_correct', 'iscorrect', 'correct_structure_id', 'correctstructureid', 'correct_option_id', 'correctoptionid', 'correct_sequence', 'correctsequence', 'rubric', 'rubric_bn', 'accepted_answers'] as $forbidden) {
        expect($keys)->not->toContain($forbidden);
    }
})->with(['en', 'bn']);
