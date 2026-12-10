<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Models\User;
use App\Services\Demo\Offers\ShowMeOffer;
use App\Services\Demo\PathwayMatcher;
use App\Services\Demo\ShowMeQuery;
use App\Services\Demo\ShowMeService;
use Tests\Feature\Demo\ShowMe\ShowMeContent;
use Tests\Support\RecordingProvider;

/*
| Handover 30 phase 3: deterministic matching (en + bn), the closed-list AI
| pick, and the offer registry. AI_PROVIDER is null in phpunit.xml.
*/

beforeEach(function (): void {
    ShowMeContent::seed($this);
    $this->heart = ShowMeContent::organ('heart');
    $this->user = User::factory()->create();
});

function showMeOffer(string $text, string $locale = 'en'): ?ShowMeOffer
{
    $test = test();

    return app(ShowMeService::class)->match(new ShowMeQuery(
        user: $test->user,
        text: $text,
        locale: $locale,
        organ: $test->heart,
    ));
}

it('matches the PRD example offline in English and Bangla, by alias', function (): void {
    app()->instance(AIProviderInterface::class, RecordingProvider::forbidden());

    $en = showMeOffer('Show me how oxygenated blood travels');
    $bn = showMeOffer('দেখাও অক্সিজেনসমৃদ্ধ রক্ত কীভাবে যায়', 'bn');

    expect($en)->toEqual(new ShowMeOffer('demonstration', 'Systemic circulation', 'systemic-circulation', null, 'alias'))
        ->and($bn)->toEqual(new ShowMeOffer('demonstration', 'দেহ-সংবহন', 'systemic-circulation', null, 'alias'));
});

it('matches with the real null provider bound, and makes no offer for an ordinary question', function (): void {
    expect(showMeOffer('Show me how oxygenated blood travels')?->matchedBy)->toBe('alias');

    app()->instance(AIProviderInterface::class, RecordingProvider::forbidden());

    expect(showMeOffer('What is the aorta?'))->toBeNull();
});

it('falls back to keywords, and never offers a pathway the heart cannot show', function (): void {
    app()->instance(AIProviderInterface::class, RecordingProvider::forbidden());
    $matcher = app(PathwayMatcher::class);

    $keyword = $matcher->match('show me how blood flows to the lungs', 'en', $this->heart);
    expect($keyword?->pathwaySlug)->toBe('pulmonary-circulation')
        ->and($keyword?->matchedBy)->toBe('keyword');

    // The airway names the heart nowhere: not a candidate even by its own name.
    expect($matcher->match('show me the airway', 'en', $this->heart))->toBeNull();

    // Longest phrase wins: "pulmonary circulation" over nothing else; Bangla name.
    expect($matcher->match('ফুসফুসীয় সংবহন দেখান', 'bn', $this->heart)?->pathwaySlug)->toBe('pulmonary-circulation')
        ->and($matcher->match('path of oxygen please', 'en', $this->heart)?->pathwaySlug)->toBe('oxygen-pathway');
});

it('lets an online model pick a slug only from the closed list', function (): void {
    $provider = RecordingProvider::answering('pulmonary-circulation');
    app()->instance(AIProviderInterface::class, $provider);

    $offer = showMeOffer('Show me the thing with the right side');

    expect($offer)->toEqual(new ShowMeOffer('demonstration', 'Pulmonary circulation', 'pulmonary-circulation', null, 'ai'))
        ->and($provider->prompt())->toBe('Show me the thing with the right side');

    foreach (['drop table', 'airway', 'Pulmonary-circulation.', 'none'] as $answer) {
        app()->instance(AIProviderInterface::class, RecordingProvider::answering($answer));
        expect(showMeOffer('Show me the thing with the right side'))->toBeNull();
    }

    app()->instance(AIProviderInterface::class, RecordingProvider::failing());
    expect(showMeOffer('Show me the thing with the right side'))->toBeNull();
});

it('asks no model when the deterministic match succeeds or the text is not a request', function (): void {
    app()->instance(AIProviderInterface::class, RecordingProvider::forbidden());

    expect(showMeOffer('Walk me through the systemic circulation')?->matchedBy)->toBe('alias')
        ->and(showMeOffer('Where is the left ventricle?'))->toBeNull();
});
