<?php

declare(strict_types=1);

use App\Enums\HealthAgeBand;
use App\Enums\HealthTopicType;
use App\Enums\NutritionRole;
use App\Models\AnatomicalStructure;
use App\Models\HealthStatement;
use App\Models\HealthTopic;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Services\Health\HealthAudience;
use App\Services\Health\HealthContentService;

/*
| Handover 36, phase 5: the HealthHub shape handover 38 serves from
| `GET /api/v1/organs/{organ}/health` (api.v1.health.hub). The route belongs to
| 38; this pins the payload it will return.
*/

it('serialises a hub to the published contract shape', function (): void {
    $organ = Organ::factory()->create();
    $structure = AnatomicalStructure::factory()->for($organ)->create();
    OrganStory::factory()->for($organ)->create();
    OrganCondition::factory()->for($organ)->create();

    $topic = HealthTopic::factory()->about($organ)->topic(HealthTopicType::Nutrition)->create();
    HealthStatement::factory()->approved()->for($topic, 'topic')->create(['nutrition_role' => NutritionRole::Limit]);

    $hub = app(HealthContentService::class)->hubFor($organ, $structure, new HealthAudience(HealthAgeBand::Teen, null, 'en'), 'en');

    $payload = json_decode(json_encode($hub->toArray(), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

    expect($payload)->toHaveKeys(['organ', 'structure', 'sections', 'legacy', 'disclaimerKey'])
        ->and(array_keys($payload['organ']))->toBe(['id', 'slug', 'name'])
        ->and(array_keys($payload['structure']))->toBe(['id', 'slug', 'name'])
        ->and($payload['disclaimerKey'])->toBe('health-admin.public.disclaimer')
        ->and($payload['sections'])->toHaveCount(1)
        ->and(array_keys($payload['sections'][0]))->toBe(['topic', 'statements'])
        ->and($payload['sections'][0]['topic'])->toBe('nutrition');

    $statement = $payload['sections'][0]['statements'][0];

    expect(array_keys($statement))->toBe([
        'id', 'body', 'nutritionRole', 'source', 'evidenceReference', 'reviewedAt', 'reviewStatus', 'contentVersion',
    ])
        ->and(array_keys($statement['source']))->toBe(['title', 'publisher', 'url', 'trustTier'])
        ->and($statement['nutritionRole'])->toBe('limit')
        ->and($statement['reviewStatus'])->toBe('approved')
        ->and($statement)->not->toHaveKey('review_notes')
        ->and($statement)->not->toHaveKey('reviewed_by');

    expect(array_keys($payload['legacy']))->toBe(['story', 'conditions'])
        ->and($payload['legacy']['story']['reviewStatus'])->toBe('unreviewed')
        ->and($payload['legacy']['conditions'][0]['reviewStatus'])->toBe('unreviewed')
        ->and($payload['legacy']['conditions'][0])->toHaveKeys([
            'slug', 'name', 'category', 'summary', 'causes', 'signs', 'prevention',
            'mechanism', 'diagnosisOverview', 'treatmentCategories', 'seekHelp',
        ]);
});

it('caches a hub that round-trips through serialisation', function (): void {
    $organ = Organ::factory()->create();
    $audience = new HealthAudience(HealthAgeBand::All, null, 'en');

    $hub = app(HealthContentService::class)->hubFor($organ, null, $audience, 'en');

    expect(unserialize(serialize($hub))->toArray())->toBe($hub->toArray());
});
