<?php

declare(strict_types=1);

use App\Enums\HealthAgeBand;
use App\Enums\HealthSourceType;
use App\Enums\HealthTopicType;
use App\Enums\ReviewStatus;
use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
use App\Models\HealthSource;
use App\Models\HealthStatement;
use App\Models\HealthTopic;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\RedFlag;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/*
| Handover 36, phase 1: the health data contract.
*/

it('creates the health tables with the contract columns', function (): void {
    expect(Schema::hasColumns('health_sources', [
        'slug', 'title', 'publisher', 'url', 'source_type', 'trust_tier', 'accessed_at', 'licence_note',
    ]))->toBeTrue()
        ->and(Schema::hasColumns('health_topics', ['subject_type', 'subject_id', 'topic', 'position']))->toBeTrue()
        ->and(Schema::hasColumns('health_statements', [
            'health_topic_id', 'body', 'nutrition_role', 'age_band', 'regions', 'health_source_id',
            'evidence_reference', 'content_version', 'review_status', 'reviewed_at', 'reviewed_by',
            'review_notes', 'position',
        ]))->toBeTrue()
        ->and(Schema::hasColumns('red_flags', [
            'slug', 'body_system_id', 'label', 'description', 'action_text', 'health_source_id',
            'review_status', 'regions', 'position',
        ]))->toBeTrue()
        ->and(Schema::hasColumns('organ_conditions', [
            'mechanism', 'diagnosis_overview', 'treatment_categories', 'seek_help', 'review_status',
        ]))->toBeTrue()
        ->and(Schema::hasColumn('users', 'region'))->toBeTrue();
});

it('defaults a new statement to draft, band all, version 1', function (): void {
    $statement = HealthStatement::factory()->create();
    $statement->refresh();

    expect($statement->review_status)->toBe(ReviewStatus::Draft)
        ->and($statement->age_band)->toBe(HealthAgeBand::All)
        ->and($statement->content_version)->toBe(1)
        ->and($statement->reviewed_by)->toBeNull();
});

it('reads existing conditions as unreviewed', function (): void {
    $condition = OrganCondition::factory()->create();

    expect($condition->refresh()->review_status)->toBe(ReviewStatus::Unreviewed);
});

it('leaves organ_stories untouched', function (): void {
    expect(Schema::getColumnListing('organ_stories'))->toEqualCanonicalizing([
        'id', 'organ_id', 'how_it_works', 'needs', 'harms', 'communication', 'narration',
        'daily_numbers', 'created_at', 'updated_at',
    ]);
});

it('relates statements to their topic, source and reviewer', function (): void {
    $statement = HealthStatement::factory()->approved()->create();

    expect($statement->topic)->toBeInstanceOf(HealthTopic::class)
        ->and($statement->source)->toBeInstanceOf(HealthSource::class)
        ->and($statement->source->source_type)->toBe(HealthSourceType::PublicHealthOrg)
        ->and($statement->reviewer)->toBeInstanceOf(User::class)
        ->and($statement->topic->statements)->toHaveCount(1)
        ->and($statement->source->statements)->toHaveCount(1);
});

it('resolves a topic subject for each subject type', function (): void {
    $organ = Organ::factory()->create();
    $structure = AnatomicalStructure::factory()->for($organ)->create();
    $system = BodySystem::query()->findOrFail($organ->body_system_id);

    foreach ([$system, $organ, $structure] as $subject) {
        $topic = HealthTopic::factory()->about($subject)->topic(HealthTopicType::Function)->create();

        expect($topic->subject()?->is($subject))->toBeTrue()
            ->and(HealthTopic::query()->forSubject($subject)->pluck('id')->all())->toBe([$topic->id]);
    }
});

it('refuses a subject that cannot carry health topics', function (): void {
    HealthTopic::subjectTypeFor(new User);
})->throws(InvalidArgumentException::class);

it('relates a red flag to its source and body system', function (): void {
    $system = BodySystem::factory()->create();
    $flag = RedFlag::factory()->create(['body_system_id' => $system->id]);

    expect($flag->source)->toBeInstanceOf(HealthSource::class)
        ->and($flag->bodySystem?->is($system))->toBeTrue()
        ->and($flag->refresh()->review_status)->toBe(ReviewStatus::Draft);
});

it('falls back to English for an untranslated statement body', function (): void {
    $statement = HealthStatement::factory()->create(['body' => 'English body']);

    expect($statement->translated('body', 'bn'))->toBe('English body');

    $statement->setTranslation('bn', 'body', 'বাংলা');

    expect($statement->translated('body', 'bn'))->toBe('বাংলা')
        ->and($statement->translated('body', 'en'))->toBe('English body');
});

it('translates red flag fields and the new condition fields', function (): void {
    $flag = RedFlag::factory()->create(['label' => 'Label']);
    $flag->setTranslation('bn', 'label', 'লেবেল');

    $condition = OrganCondition::factory()->create(['seek_help' => ['a']]);
    $condition->setTranslation('bn', 'seek_help', ['ক']);

    expect($flag->translated('label', 'bn'))->toBe('লেবেল')
        ->and($flag->translated('action_text', 'bn'))->toBe('Fixture action')
        ->and($condition->refresh()->translated('seek_help', 'bn'))->toBe(['ক']);
});

it('does not mass-assign review state', function (): void {
    new HealthStatement(['review_status' => 'approved', 'reviewed_by' => 1, 'body' => 'x']);
})->throws(Illuminate\Database\Eloquent\MassAssignmentException::class);

it('stores a user region', function (): void {
    $user = User::factory()->create(['region' => 'BD']);

    expect($user->refresh()->region)->toBe('BD');
});
