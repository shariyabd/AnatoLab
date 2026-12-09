<?php

declare(strict_types=1);

use App\Enums\EducationLevel;
use App\Enums\HealthAgeBand;
use App\Enums\HealthTopicType;
use App\Enums\ReviewStatus;
use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
use App\Models\HealthStatement;
use App\Models\HealthTopic;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\RedFlag;
use App\Models\User;
use App\Services\Health\HealthAudience;
use App\Services\Health\HealthContentService;
use App\Services\Health\HealthHub;

/*
| Handover 36, phase 2: the only read path for health content, and its
| visibility rules.
*/

beforeEach(function (): void {
    $this->organ = Organ::factory()->create();
    $this->system = BodySystem::query()->findOrFail($this->organ->body_system_id);
    $this->adult = new HealthAudience(HealthAgeBand::Adult, 'BD', 'en');
    $this->teen = new HealthAudience(HealthAgeBand::Teen, 'BD', 'en');
});

function healthService(bool $preview = false): HealthContentService
{
    config(['health.show_unreviewed' => $preview]);
    app()->forgetInstance(HealthContentService::class);

    return app(HealthContentService::class);
}

function statementFor(mixed $subject, HealthTopicType $topic = HealthTopicType::HealthyHabits, array $attributes = [], bool $approved = true): HealthStatement
{
    $topicRow = HealthTopic::query()->forSubject($subject)->where('topic', $topic->value)->first()
        ?? HealthTopic::factory()->about($subject)->topic($topic)->create();

    $factory = HealthStatement::factory()->for($topicRow, 'topic');

    return ($approved ? $factory->approved() : $factory)->create($attributes);
}

/**
 * @return list<string>
 */
function hubBodies(HealthHub $hub, HealthTopicType $topic = HealthTopicType::HealthyHabits): array
{
    foreach ($hub->sections as $section) {
        if ($section->topic === $topic) {
            return array_map(static fn ($s): string => $s->body, $section->statements);
        }
    }

    return [];
}

it('maps education level to an age band', function (EducationLevel $level, HealthAgeBand $band): void {
    $user = User::factory()->create(['education_level' => $level, 'region' => 'bd']);
    $audience = HealthAudience::fromUser($user, 'bn');

    expect($audience->band)->toBe($band)
        ->and($audience->region)->toBe('BD')
        ->and($audience->locale)->toBe('bn');
})->with([
    [EducationLevel::MiddleSchool, HealthAgeBand::Under13],
    [EducationLevel::HighSchool, HealthAgeBand::Teen],
    [EducationLevel::Advanced, HealthAgeBand::Adult],
]);

it('returns only approved statements', function (ReviewStatus $status): void {
    statementFor($this->organ, attributes: ['body' => 'approved one']);
    statementFor($this->organ, attributes: ['body' => 'hidden', 'review_status' => $status], approved: false);

    $hub = healthService()->hubFor($this->organ, null, $this->adult, 'en');

    expect(hubBodies($hub))->toBe(['approved one'])
        ->and(healthService()->approvedStatements($this->organ, HealthTopicType::HealthyHabits, $this->adult, 'en')->pluck('body')->all())
        ->toBe(['approved one']);
})->with([ReviewStatus::Draft, ReviewStatus::InReview, ReviewStatus::Retired]);

it('includes drafts flagged with their status only when show_unreviewed is on', function (): void {
    statementFor($this->organ, attributes: ['body' => 'approved one']);
    statementFor($this->organ, attributes: ['body' => 'a draft', 'position' => 1], approved: false);
    statementFor($this->organ, attributes: ['body' => 'retired', 'review_status' => ReviewStatus::Retired, 'position' => 2], approved: false);

    $hub = healthService(preview: true)->hubFor($this->organ, null, $this->adult, 'en');
    $section = $hub->sections[0];

    expect(array_map(fn ($s): array => [$s->body, $s->reviewStatus], $section->statements))
        ->toBe([['approved one', 'approved'], ['a draft', 'draft']])
        // The tutor's read path never previews.
        ->and(healthService(preview: true)->approvedStatements($this->organ, HealthTopicType::HealthyHabits, $this->adult, 'en'))
        ->toHaveCount(1);
});

it('forces show_unreviewed off in production', function (): void {
    statementFor($this->organ, attributes: ['body' => 'a draft'], approved: false);
    app()->detectEnvironment(fn (): string => 'production');

    $hub = healthService(preview: true)->hubFor($this->organ, null, $this->adult, 'en');

    expect($hub->sections)->toBe([]);
});

it('never shows an 18_plus statement to a 13_18 audience', function (): void {
    statementFor($this->organ, attributes: ['body' => 'for adults', 'age_band' => HealthAgeBand::Adult]);
    statementFor($this->organ, attributes: ['body' => 'for teens', 'age_band' => HealthAgeBand::Teen]);
    statementFor($this->organ, attributes: ['body' => 'for everyone', 'age_band' => HealthAgeBand::All]);

    expect(hubBodies(healthService()->hubFor($this->organ, null, $this->teen, 'en')))
        ->toEqualCanonicalizing(['for teens', 'for everyone'])
        ->and(hubBodies(healthService()->hubFor($this->organ, null, $this->adult, 'en')))
        ->toEqualCanonicalizing(['for adults', 'for everyone'])
        ->and(hubBodies(healthService()->hubFor($this->organ, null, new HealthAudience(HealthAgeBand::All, null, 'en'), 'en')))
        ->toBe(['for everyone']);
});

it('hides a region-restricted statement from other regions', function (): void {
    statementFor($this->organ, attributes: ['body' => 'bangladesh only', 'regions' => ['BD']]);
    statementFor($this->organ, attributes: ['body' => 'everywhere']);

    expect(hubBodies(healthService()->hubFor($this->organ, null, $this->adult, 'en')))
        ->toEqualCanonicalizing(['bangladesh only', 'everywhere'])
        ->and(hubBodies(healthService()->hubFor($this->organ, null, new HealthAudience(HealthAgeBand::Adult, 'GB', 'en'), 'en')))
        ->toBe(['everywhere'])
        ->and(hubBodies(healthService()->hubFor($this->organ, null, new HealthAudience(HealthAgeBand::Adult, null, 'en'), 'en')))
        ->toBe(['everywhere']);
});

it('falls back structure, then organ, then body system, per topic', function (): void {
    $structure = AnatomicalStructure::factory()->for($this->organ)->create();

    statementFor($structure, HealthTopicType::Function, ['body' => 'structure function']);
    statementFor($this->organ, HealthTopicType::Function, ['body' => 'organ function']);
    statementFor($this->organ, HealthTopicType::Nutrition, ['body' => 'organ nutrition']);
    statementFor($this->system, HealthTopicType::Nutrition, ['body' => 'system nutrition']);
    statementFor($this->system, HealthTopicType::Prevention, ['body' => 'system prevention']);

    $withStructure = healthService()->hubFor($this->organ, $structure, $this->adult, 'en');
    $organOnly = healthService()->hubFor($this->organ, null, $this->adult, 'en');

    expect(array_map(fn ($s): string => $s->topic->value, $withStructure->sections))->toBe(['function', 'nutrition', 'prevention'])
        ->and(hubBodies($withStructure, HealthTopicType::Function))->toBe(['structure function'])
        ->and(hubBodies($withStructure, HealthTopicType::Nutrition))->toBe(['organ nutrition'])
        ->and(hubBodies($withStructure, HealthTopicType::Prevention))->toBe(['system prevention'])
        ->and(hubBodies($organOnly, HealthTopicType::Function))->toBe(['organ function'])
        ->and($withStructure->structure['id'])->toBe($structure->id);
});

it('refuses a structure from another organ', function (): void {
    $other = AnatomicalStructure::factory()->create();

    healthService()->hubFor($this->organ, $other, $this->adult, 'en');
})->throws(InvalidArgumentException::class);

it('serves the Bangla body, falling back to English', function (): void {
    $translated = statementFor($this->organ, attributes: ['body' => 'english one']);
    $translated->setTranslation('bn', 'body', 'বাংলা এক');
    statementFor($this->organ, attributes: ['body' => 'english two', 'position' => 1]);

    expect(hubBodies(healthService()->hubFor($this->organ, null, $this->adult, 'bn')))->toBe(['বাংলা এক', 'english two']);
});

it('carries the source on every statement', function (): void {
    $statement = statementFor($this->organ);

    $view = healthService()->hubFor($this->organ, null, $this->adult, 'en')->sections[0]->statements[0];

    expect($view->source->publisher)->toBe($statement->source->publisher)
        ->and($view->source->url)->toBe($statement->source->url)
        ->and($view->source->trustTier)->toBe(1)
        ->and($view->evidenceReference)->toBe('section 1')
        ->and($view->reviewedAt)->not->toBeNull();
});

it('labels legacy conditions and stories unreviewed', function (): void {
    OrganCondition::factory()->for($this->organ)->create(['name' => 'Legacy condition']);

    $legacy = healthService()->hubFor($this->organ, null, $this->adult, 'en')->legacy;

    expect($legacy['conditions'])->toHaveCount(1)
        ->and($legacy['conditions'][0]['name'])->toBe('Legacy condition')
        ->and($legacy['conditions'][0]['reviewStatus'])->toBe('unreviewed')
        ->and($legacy['story'])->toBeNull();
});

it('busts the cached hub when a statement changes', function (): void {
    $service = healthService();
    $statement = statementFor($this->organ, attributes: ['body' => 'before']);

    expect(hubBodies($service->hubFor($this->organ, null, $this->adult, 'en')))->toBe(['before']);

    $statement->update(['body' => 'after']);

    expect(hubBodies($service->hubFor($this->organ, null, $this->adult, 'en')))->toBe(['after']);
});

it('returns approved red flags for a system plus the general ones, by region', function (): void {
    $otherSystem = BodySystem::factory()->create();

    RedFlag::factory()->approved()->create(['label' => 'general']);
    RedFlag::factory()->approved()->create(['label' => 'this system', 'body_system_id' => $this->system->id]);
    RedFlag::factory()->approved()->create(['label' => 'other system', 'body_system_id' => $otherSystem->id]);
    RedFlag::factory()->approved()->create(['label' => 'gb only', 'regions' => ['GB']]);
    RedFlag::factory()->create(['label' => 'draft']);

    $labels = fn (?BodySystem $system, ?string $region): array => healthService()
        ->redFlags($system, $region, 'en')->pluck('label')->all();

    expect($labels($this->system, 'BD'))->toEqualCanonicalizing(['general', 'this system'])
        ->and($labels(null, 'gb'))->toEqualCanonicalizing(['general', 'this system', 'other system', 'gb only'])
        ->and(healthService(preview: true)->redFlags(null, null, 'en')->pluck('label')->all())
        ->toContain('draft');
});
