<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\I18n\Locale;
use App\Support\I18n\TranslationCatalog;
use Illuminate\Support\Facades\File;

/*
| Handover 19 (C3): lang/<locale>/ui/<namespace>.json, flattened, merged over
| English, shared with every Inertia page.
*/

function catalogFixture(array $files): string
{
    $root = sys_get_temp_dir().'/anatolab-i18n-'.bin2hex(random_bytes(6));

    foreach ($files as $path => $contents) {
        File::ensureDirectoryExists(dirname("{$root}/{$path}"));
        File::put("{$root}/{$path}", is_string($contents) ? $contents : json_encode($contents, JSON_UNESCAPED_UNICODE));
    }

    catalogFixtureRoots($root);

    return $root;
}

/**
 * @return list<string> every fixture root made so far; passing one records it
 */
function catalogFixtureRoots(?string $add = null, bool $clear = false): array
{
    static $roots = [];

    if ($add !== null) {
        $roots[] = $add;
    }

    $current = $roots;

    if ($clear) {
        $roots = [];
    }

    return $current;
}

afterEach(function (): void {
    foreach (catalogFixtureRoots(clear: true) as $root) {
        File::deleteDirectory($root);
    }
});

it('flattens nested files under their namespace', function (): void {
    $catalog = new TranslationCatalog(catalogFixture([
        'en/ui/shell.json' => ['nav' => ['explore' => 'Explore'], 'log_in' => 'Log in'],
        'en/ui/quiz.json' => ['start' => 'Start'],
    ]));

    expect($catalog->messages(Locale::En))->toBe([
        'quiz.start' => 'Start',
        'shell.log_in' => 'Log in',
        'shell.nav.explore' => 'Explore',
    ])->and($catalog->namespaces(Locale::En))->toBe(['quiz', 'shell']);
});

it('lays the locale over English, treating empty strings as untranslated', function (): void {
    $catalog = new TranslationCatalog(catalogFixture([
        'en/ui/shell.json' => ['a' => 'One', 'b' => 'Two', 'c' => 'Three'],
        'bn/ui/shell.json' => ['a' => 'এক', 'b' => ''],
    ]));

    expect($catalog->messages(Locale::Bn))->toBe([
        'shell.a' => 'এক',
        'shell.b' => 'Two',
        'shell.c' => 'Three',
    ])
        ->and($catalog->strings(Locale::Bn))->toBe(['shell.a' => 'এক'])
        ->and($catalog->get('shell.c', Locale::Bn))->toBe('Three')
        ->and($catalog->get('shell.nope', Locale::Bn))->toBeNull();
});

it('fails loudly on a malformed file rather than shipping half a catalog', function (array $files, string $message): void {
    $catalog = new TranslationCatalog(catalogFixture($files));

    expect(fn () => $catalog->messages(Locale::En))->toThrow(RuntimeException::class, $message);
})->with([
    'invalid json' => [['en/ui/shell.json' => '{"a": '], 'is not valid JSON'],
    'a list' => [['en/ui/shell.json' => '["a"]'], 'must contain a JSON object'],
    'a number leaf' => [['en/ui/shell.json' => '{"a": 1}'], 'must be a string'],
    'bad namespace' => [['en/ui/Shell Page.json' => '{}'], 'invalid namespace'],
]);

it('shares locale, locales and the merged messages with every page', function (): void {
    $this->withCookie('locale', 'bn')
        ->get('/login')
        ->assertInertia(fn ($page) => $page
            ->where('locale', 'bn')
            ->where('locales', [
                ['code' => 'en', 'label' => 'English', 'nativeLabel' => 'English'],
                ['code' => 'bn', 'label' => 'Bangla', 'nativeLabel' => 'বাংলা'],
            ])
            ->where('messages', fn ($messages): bool => collect($messages)->get('shell.register') === 'নিবন্ধন')
        );
});

it('localises nav labels from shell.nav.<key>, keeping the config label otherwise', function (): void {
    config()->set('navigation.main', [
        ['key' => 'explore', 'label' => 'Explore', 'route' => 'dashboard', 'icon' => null, 'roles' => ['student'], 'order' => 10],
        ['key' => 'brand-new', 'label' => 'Brand new', 'route' => 'dashboard', 'icon' => null, 'roles' => ['student'], 'order' => 20],
    ]);

    $this->actingAs(User::factory()->create())
        ->withCookie('locale', 'bn')
        ->get('/dashboard')
        ->assertInertia(fn ($page) => $page
            ->where('navigation.main.0.label', 'অন্বেষণ')
            ->where('navigation.main.1.label', 'Brand new')
        );
});

/*
| The real catalogs. Every lane adds files here, so these run over whatever
| exists: a Bangla key with no English twin is a typo or a stale key, and a
| placeholder the English does not have will render as literal "{name}".
*/

it('has no Bangla key that English lacks', function (): void {
    $catalog = new TranslationCatalog;

    $orphans = array_diff(array_keys($catalog->strings(Locale::Bn)), array_keys($catalog->strings(Locale::En)));

    expect(array_values($orphans))->toBe([]);
});

it('keeps the same placeholders and plural shape in Bangla as in English', function (): void {
    $catalog = new TranslationCatalog;
    $english = $catalog->strings(Locale::En);
    $mismatches = [];

    foreach ($catalog->strings(Locale::Bn) as $key => $bangla) {
        $source = $english[$key] ?? null;

        if ($source === null) {
            continue;
        }

        preg_match_all('/\{(\w+)\}/', $source, $expected);
        preg_match_all('/\{(\w+)\}/', $bangla, $actual);

        $expectedNames = array_unique($expected[1]);
        $actualNames = array_unique($actual[1]);
        sort($expectedNames);
        sort($actualNames);

        if ($expectedNames !== $actualNames || substr_count($source, '|') !== substr_count($bangla, '|')) {
            $mismatches[] = $key;
        }
    }

    expect($mismatches)->toBe([]);
});

it('translates the whole shell namespace into Bangla', function (): void {
    $catalog = new TranslationCatalog;
    $shell = static fn (array $strings): array => array_values(array_filter(
        array_keys($strings),
        static fn (string $key): bool => str_starts_with($key, 'shell.'),
    ));

    expect($shell($catalog->strings(Locale::Bn)))->toBe($shell($catalog->strings(Locale::En)));
});

it('has a Bangla nav label for every configured nav entry', function (): void {
    $catalog = new TranslationCatalog;

    /** @var array<string, list<array{key: string}>> $sections */
    $sections = config('navigation');

    foreach ($sections as $items) {
        foreach ($items as $item) {
            expect($catalog->strings(Locale::Bn))->toHaveKey("shell.nav.{$item['key']}");
        }
    }
});

it('translates Laravel’s own messages into Bangla', function (): void {
    app()->setLocale('bn');

    expect(__('auth.failed'))->toBe('এই তথ্যের সঙ্গে আমাদের কোনো রেকর্ড মেলেনি।')
        ->and(__('validation.required', ['attribute' => __('validation.attributes.email')]))
        ->toBe('ইমেইল দেওয়া আবশ্যক।')
        ->and(__('pagination.next'))->toBe('পরের &raquo;')
        ->and(__('passwords.reset'))->toBe('আপনার পাসওয়ার্ড নতুন করে সেট করা হয়েছে।');

    // Every key of the framework's English validation file exists in Bangla.
    $english = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
    $bangla = require lang_path('bn/validation.php');

    expect(array_diff(array_keys($english), array_keys($bangla)))->toBe([]);
});
