<?php

declare(strict_types=1);

namespace Tests\Feature\I18n;

use App\Models\Concerns\HasTranslations;
use App\Models\ContentTranslation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/*
| Handover 19 (C3): content translations. The trait is exercised on a small
| fixture model so this test does not depend on any content lane's schema.
*/

/**
 * @property int $id
 * @property string $name
 * @property string|null $summary
 * @property array<int, mixed>|null $facts
 * @property string $slug
 */
class TranslatableThing extends Model
{
    use HasTranslations, SoftDeletes;

    protected $table = 'translatable_things';

    protected $guarded = [];

    public function translatable(): array
    {
        return ['name', 'summary', 'facts'];
    }

    protected function casts(): array
    {
        return ['facts' => 'array'];
    }
}

beforeEach(function (): void {
    Schema::create('translatable_things', function (Blueprint $table): void {
        $table->id();
        $table->string('slug');
        $table->string('name');
        $table->text('summary')->nullable();
        $table->json('facts')->nullable();
        $table->softDeletes();
        $table->timestamps();
    });
});

function thing(string $slug = 'heart'): TranslatableThing
{
    return TranslatableThing::query()->create([
        'slug' => $slug,
        'name' => ucfirst($slug),
        'summary' => "The {$slug}.",
        'facts' => [['label' => 'Beats', 'value' => '100,000 a day']],
    ]);
}

it('returns the translation for a locale and the base column otherwise', function (): void {
    $heart = thing();
    $heart->setTranslation('bn', 'name', 'হৃৎপিণ্ড');

    expect($heart->translated('name', 'bn'))->toBe('হৃৎপিণ্ড')
        ->and($heart->translated('name', 'en'))->toBe('Heart')
        // Untranslated field → the English column, never a blank.
        ->and($heart->translated('summary', 'bn'))->toBe('The heart.');
});

it('defaults to the application locale', function (): void {
    $heart = thing();
    $heart->setTranslation('bn', 'name', 'হৃৎপিণ্ড');

    App::setLocale('bn');
    expect($heart->translated('name'))->toBe('হৃৎপিণ্ড');

    App::setLocale('en');
    expect($heart->translated('name'))->toBe('Heart');
});

it('stores JSON fields as JSON strings and hands them back decoded', function (): void {
    $heart = thing();
    $facts = [['label' => 'স্পন্দন', 'value' => 'দিনে ১,০০,০০০ বার']];

    $heart->setTranslation('bn', 'facts', $facts);

    $row = ContentTranslation::query()->where('field', 'facts')->sole();
    expect($row->value)->toBe(json_encode($facts, JSON_UNESCAPED_UNICODE))
        ->and($heart->translated('facts', 'bn'))->toBe($facts)
        ->and($heart->translated('facts', 'en'))->toBe([['label' => 'Beats', 'value' => '100,000 a day']]);
});

it('replaces rather than duplicates on a second write (seeders are idempotent)', function (): void {
    $heart = thing();

    $heart->setTranslations('bn', ['name' => 'হৃদয়', 'summary' => 'হৃৎপিণ্ড।']);
    $heart->setTranslations('bn', ['name' => 'হৃৎপিণ্ড']);

    expect(ContentTranslation::query()->count())->toBe(2)
        ->and($heart->translated('name', 'bn'))->toBe('হৃৎপিণ্ড')
        ->and($heart->translatedAttributes('bn'))->toBe([
            'name' => 'হৃৎপিণ্ড',
            'summary' => 'হৃৎপিণ্ড।',
            'facts' => [['label' => 'Beats', 'value' => '100,000 a day']],
        ]);
});

it('eager-loads one locale for a whole list with no N+1', function (): void {
    foreach (['heart', 'lungs', 'liver', 'kidney', 'brain'] as $slug) {
        thing($slug)->setTranslations('bn', ['name' => "{$slug}-bn", 'facts' => [['label' => $slug]]]);
    }
    DB::flushQueryLog();
    DB::enableQueryLog();

    $things = TranslatableThing::query()->withTranslations('bn')->orderBy('id')->get();
    $names = $things->map(fn (TranslatableThing $thing) => $thing->translated('name', 'bn'))->all();
    $facts = $things->map(fn (TranslatableThing $thing) => $thing->translated('facts', 'bn'))->all();
    $summaries = $things->map(fn (TranslatableThing $thing) => $thing->translated('summary', 'bn'))->all();

    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queries)->toBe(2)
        ->and($names)->toBe(['heart-bn', 'lungs-bn', 'liver-bn', 'kidney-bn', 'brain-bn'])
        ->and($facts[0])->toBe([['label' => 'heart']])
        ->and($summaries[4])->toBe('The brain.');
});

it('adds no query at all for English', function (): void {
    thing()->setTranslation('bn', 'name', 'হৃৎপিণ্ড');

    DB::flushQueryLog();
    DB::enableQueryLog();

    $names = TranslatableThing::query()->withTranslations('en')->get()
        ->map(fn (TranslatableThing $thing) => $thing->translated('name', 'en'))->all();

    expect(count(DB::getQueryLog()))->toBe(1)
        ->and($names)->toBe(['Heart']);
    DB::disableQueryLog();
});

it('keeps a loaded relation in step with a write', function (): void {
    thing();
    $heart = TranslatableThing::query()->withTranslations('bn')->sole();

    $heart->setTranslation('bn', 'name', 'হৃৎপিণ্ড');

    expect($heart->translated('name', 'bn'))->toBe('হৃৎপিণ্ড');
});

it('falls back to the column when a stored JSON translation is corrupt', function (): void {
    $heart = thing();
    $heart->setTranslation('bn', 'facts', '{not json');

    expect($heart->translated('facts', 'bn'))->toBe([['label' => 'Beats', 'value' => '100,000 a day']]);
});

it('refuses writes that would corrupt the model', function (callable $write, string $message): void {
    expect(fn () => $write(thing()))->toThrow(InvalidArgumentException::class, $message);
})->with([
    'untranslatable field' => [fn (TranslatableThing $t) => $t->setTranslation('bn', 'slug', 'x'), 'not translatable'],
    'base locale' => [fn (TranslatableThing $t) => $t->setTranslation('en', 'name', 'x'), 'base locale'],
    'unsupported locale' => [fn (TranslatableThing $t) => $t->setTranslation('fr', 'name', 'x'), 'Unsupported locale'],
    'array into text' => [fn (TranslatableThing $t) => $t->setTranslation('bn', 'name', ['x']), 'not a JSON column'],
]);

it('deletes translations with a force-deleted row, keeps them through a soft delete', function (): void {
    $heart = thing();
    $heart->setTranslation('bn', 'name', 'হৃৎপিণ্ড');

    $heart->delete();
    expect(ContentTranslation::query()->count())->toBe(1);

    $heart->forceDelete();
    expect(ContentTranslation::query()->count())->toBe(0);
});

it('holds one row per model, locale and field at the database level', function (): void {
    $heart = thing();
    $attributes = [
        'translatable_type' => $heart->getMorphClass(),
        'translatable_id' => $heart->id,
        'locale' => 'bn',
        'field' => 'name',
        'value' => 'a',
    ];

    ContentTranslation::query()->create($attributes);

    expect(fn () => ContentTranslation::query()->create([...$attributes, 'value' => 'b']))
        ->toThrow(\Illuminate\Database\UniqueConstraintViolationException::class);
});
