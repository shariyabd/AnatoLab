<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Models\User;
use App\Services\Demo\Offers\PathwayOfferSource;
use App\Services\Demo\Offers\ShowMeOffer;
use App\Services\Demo\Offers\ShowMeOfferRegistry;
use App\Services\Demo\ShowMeQuery;
use App\Services\Demo\ShowMeService;
use App\Services\Tours\TourOfferSource;
use Tests\Feature\Tours\TourContent;
use Tests\Support\RecordingProvider;

/*
| Handover 31, phase 4: "Let's explore the heart in five minutes" in the tutor.
*/

beforeEach(function (): void {
    TourContent::seed($this);
    app()->instance(AIProviderInterface::class, RecordingProvider::forbidden());
    $this->user = User::factory()->create();
    $this->heart = TourContent::organ('heart');
    $this->lungs = TourContent::organ('lungs');
});

function matchOffer(string $text, mixed $organ, string $locale = 'en'): ?ShowMeOffer
{
    return app(ShowMeService::class)->match(new ShowMeQuery(test()->user, $text, $locale, $organ));
}

it('registers the tour source ahead of the pathway source', function (): void {
    $sources = iterator_to_array(app()->tagged(ShowMeOfferRegistry::TAG));
    $classes = array_map(static fn (object $source): string => $source::class, $sources);

    expect($classes)->toContain(TourOfferSource::class)
        ->and($classes)->toContain(PathwayOfferSource::class)
        ->and(app(TourOfferSource::class)->priority())->toBeLessThan(app(PathwayOfferSource::class)->priority());
});

it('offers the heart tour as a link, deterministically, with no AI call', function (string $text, mixed $organ): void {
    $offer = matchOffer($text, $organ === 'heart' ? $this->heart : ($organ === 'lungs' ? $this->lungs : null));

    expect($offer)->not->toBeNull()
        ->and($offer?->kind)->toBe('link')
        ->and($offer?->href)->toBe('/tours/heart-in-five-minutes')
        ->and($offer?->pathwaySlug)->toBeNull()
        ->and($offer?->matchedBy)->toBe('tour')
        ->and($offer?->title)->toBe('The heart in five minutes');
})->with([
    'the PRD example on the heart' => ["Let's explore the heart in five minutes", 'heart'],
    'a tour of the organ on stage' => ['Can I take a tour?', 'heart'],
    'guide me, naming the heart elsewhere' => ['Guide me through the heart', 'lungs'],
    'an alias with no organ on stage' => ['I want the heart tour please', null],
]);

it('answers through the API in Bangla too', function (): void {
    $this->actingAs($this->user->forceFill(['locale' => 'bn']));
    $this->user->save();

    $this->postJson(route('api.v1.show-me.match'), ['query' => 'পাঁচ মিনিটে হৃৎপিণ্ড ঘুরে দেখাও', 'organ_slug' => 'heart'])
        ->assertOk()
        ->assertExactJson(['data' => ['offer' => [
            'kind' => 'link',
            'title' => 'পাঁচ মিনিটে হৃৎপিণ্ড',
            'href' => '/tours/heart-in-five-minutes',
            'matchedBy' => 'tour',
        ]]]);
});

it('leaves pathway requests and organs without a tour to handover 30', function (): void {
    $pathway = matchOffer('Show me how oxygenated blood travels', $this->heart);

    expect($pathway?->kind)->toBe('demonstration')
        ->and($pathway?->pathwaySlug)->toBe('systemic-circulation')
        ->and($pathway?->matchedBy)->not->toBe('tour')
        ->and(matchOffer('Give me a tour', $this->lungs))->toBeNull()
        ->and(matchOffer('What does the aorta do?', $this->heart))->toBeNull();
});

it('offers nothing once the tour is unpublished', function (): void {
    TourContent::heartTour()->forceFill(['is_published' => false])->save();

    expect(matchOffer("Let's explore the heart in five minutes", $this->heart))->toBeNull();
});
