<?php

declare(strict_types=1);

use App\Enums\ReviewStatus;
use App\Models\HealthSource;
use App\Models\HealthStatement;
use App\Models\RedFlag;
use App\Models\User;

/*
| Handover 36, phase 3: the review queue, the source register and red flags.
|
| A non-admin gets 404 rather than 403, like every other admin URL:
| EnsureUserIsAdmin answers a student exactly as it answers a stranger.
*/

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->create(['name' => 'Ada Admin']);
    $this->student = User::factory()->create();
    $this->statement = HealthStatement::factory()->create(['body' => 'Original body']);
    $this->source = $this->statement->source;
    $this->flag = RedFlag::factory()->create();
});

/**
 * @return list<array{0: string, 1: string}>
 */
function healthAdminRoutes(HealthStatement $statement, HealthSource $source, RedFlag $flag): array
{
    return [
        ['get', '/admin/health/statements'],
        ['get', "/admin/health/statements/{$statement->id}"],
        ['get', "/admin/health/statements/{$statement->id}/edit"],
        ['put', "/admin/health/statements/{$statement->id}"],
        ['post', "/admin/health/statements/{$statement->id}/submit"],
        ['post', "/admin/health/statements/{$statement->id}/approve"],
        ['post', "/admin/health/statements/{$statement->id}/reject"],
        ['post', "/admin/health/statements/{$statement->id}/retire"],
        ['get', '/admin/health/sources'],
        ['get', '/admin/health/sources/create'],
        ['post', '/admin/health/sources'],
        ['get', "/admin/health/sources/{$source->id}/edit"],
        ['put', "/admin/health/sources/{$source->id}"],
        ['get', '/admin/health/red-flags'],
        ['get', "/admin/health/red-flags/{$flag->id}/edit"],
        ['put', "/admin/health/red-flags/{$flag->id}"],
        ['post', "/admin/health/red-flags/{$flag->id}/approve"],
    ];
}

/**
 * @return array<string, mixed>
 */
function statementPayload(HealthStatement $statement, array $overrides = []): array
{
    return [
        'body' => $statement->body,
        'age_band' => $statement->age_band->value,
        'nutrition_role' => null,
        'health_source_id' => $statement->health_source_id,
        'evidence_reference' => $statement->evidence_reference,
        'regions' => [],
        ...$overrides,
    ];
}

it('covers every admin.health route in the table', function (): void {
    $declared = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($route): bool => str_starts_with((string) $route->getName(), 'admin.health.'));

    expect($declared)->toHaveCount(count(healthAdminRoutes($this->statement, $this->source, $this->flag)));

    foreach ($declared as $route) {
        expect($route->middleware())->toContain('auth')->toContain('admin');
    }
});

it('denies every health admin route to a student', function (): void {
    foreach (healthAdminRoutes($this->statement, $this->source, $this->flag) as [$verb, $url]) {
        $this->actingAs($this->student)
            ->call(strtoupper($verb), $url, ['notes' => 'x'])
            ->assertNotFound("{$verb} {$url} was reachable by a student");
    }

    expect($this->statement->refresh()->review_status)->toBe(ReviewStatus::Draft);
});

it('challenges a guest on every health admin route', function (): void {
    foreach (healthAdminRoutes($this->statement, $this->source, $this->flag) as [$verb, $url]) {
        expect($this->call(strtoupper($verb), $url)->getStatusCode())->toBeIn([302, 401, 419]);
    }
});

it('lets an admin reach every health admin page', function (): void {
    foreach (healthAdminRoutes($this->statement, $this->source, $this->flag) as [$verb, $url]) {
        if ($verb === 'get') {
            $this->actingAs($this->admin)->get($url)->assertOk("{$url} was not reachable by an admin");
        }
    }
});

it('lists statements with their source and filters by status and topic', function (): void {
    HealthStatement::factory()->inStatus(ReviewStatus::InReview)->create();

    $props = $this->actingAs($this->admin)
        ->get('/admin/health/statements?status=in_review')
        ->viewData('page')['props'];

    expect($props['statements']['data'])->toHaveCount(1)
        ->and($props['statements']['data'][0]['reviewStatus'])->toBe('in_review')
        ->and($props['statements']['data'][0]['source'])->toHaveKeys(['title', 'publisher', 'url', 'trustTier']);

    $organ = $this->statement->topic->subject();
    $byOrgan = $this->actingAs($this->admin)
        ->get("/admin/health/statements?organ={$organ?->getKey()}")
        ->viewData('page')['props'];

    expect(collect($byOrgan['statements']['data'])->pluck('id')->all())->toBe([(string) $this->statement->id])
        ->and($byOrgan['subjects'])->toHaveKey("organ:{$organ?->getKey()}");
});

it('walks a statement through submit and approve', function (): void {
    $this->actingAs($this->admin)->post("/admin/health/statements/{$this->statement->id}/submit")->assertSessionHasNoErrors();
    expect($this->statement->refresh()->review_status)->toBe(ReviewStatus::InReview);

    $this->actingAs($this->admin)
        ->post("/admin/health/statements/{$this->statement->id}/approve", ['notes' => 'Checked against section 1'])
        ->assertSessionHasNoErrors();

    $this->statement->refresh();

    expect($this->statement->review_status)->toBe(ReviewStatus::Approved)
        ->and($this->statement->reviewed_at)->not->toBeNull()
        ->and($this->statement->reviewed_by)->toBe($this->admin->id)
        ->and($this->statement->review_notes)->toBe('Checked against section 1')
        ->and($this->statement->approved_body)->toBe('Original body');
});

it('requires notes to approve or reject', function (string $action): void {
    $this->statement->forceFill(['review_status' => ReviewStatus::InReview])->save();

    $this->actingAs($this->admin)
        ->post("/admin/health/statements/{$this->statement->id}/{$action}", ['notes' => ''])
        ->assertSessionHasErrors('notes');

    expect($this->statement->refresh()->review_status)->toBe(ReviewStatus::InReview);
})->with(['approve', 'reject']);

it('refuses to approve a statement that was never submitted', function (): void {
    $this->actingAs($this->admin)
        ->post("/admin/health/statements/{$this->statement->id}/approve", ['notes' => 'ok'])
        ->assertSessionHasErrors('status');

    expect($this->statement->refresh()->review_status)->toBe(ReviewStatus::Draft);
});

it('rejects back to draft with notes and retires', function (): void {
    $this->statement->forceFill(['review_status' => ReviewStatus::InReview])->save();

    $this->actingAs($this->admin)
        ->post("/admin/health/statements/{$this->statement->id}/reject", ['notes' => 'Cite the section'])
        ->assertSessionHasNoErrors();

    expect($this->statement->refresh()->review_status)->toBe(ReviewStatus::Draft)
        ->and($this->statement->review_notes)->toBe('Cite the section');

    $this->actingAs($this->admin)->post("/admin/health/statements/{$this->statement->id}/retire")->assertSessionHasNoErrors();

    expect($this->statement->refresh()->review_status)->toBe(ReviewStatus::Retired);
});

it('returns an edited approved statement to draft as a new version', function (): void {
    $approved = HealthStatement::factory()->approved()->create(['body' => 'Approved body', 'approved_body' => 'Approved body']);

    $this->actingAs($this->admin)
        ->put("/admin/health/statements/{$approved->id}", statementPayload($approved, ['body' => 'Edited body']))
        ->assertSessionHasNoErrors();

    $approved->refresh();

    expect($approved->review_status)->toBe(ReviewStatus::Draft)
        ->and($approved->content_version)->toBe(2)
        ->and($approved->body)->toBe('Edited body')
        ->and($approved->approved_body)->toBe('Approved body');

    $page = $this->actingAs($this->admin)->get("/admin/health/statements/{$approved->id}/edit")->viewData('page')['props'];

    expect($page['statement']['approvedBody'])->toBe('Approved body')
        ->and($page['statement']['body'])->toBe('Edited body');
});

it('treats a Bangla edit of an approved statement as a change', function (): void {
    $approved = HealthStatement::factory()->approved()->create();

    $this->actingAs($this->admin)
        ->put("/admin/health/statements/{$approved->id}", statementPayload($approved, ['body_bn' => 'নতুন']))
        ->assertSessionHasNoErrors();

    expect($approved->refresh()->review_status)->toBe(ReviewStatus::Draft)
        ->and($approved->content_version)->toBe(2)
        ->and($approved->translated('body', 'bn'))->toBe('নতুন');
});

it('leaves an approved statement alone when nothing changed', function (): void {
    $approved = HealthStatement::factory()->approved()->create();

    $this->actingAs($this->admin)
        ->put("/admin/health/statements/{$approved->id}", statementPayload($approved, ['body_bn' => '']))
        ->assertSessionHasNoErrors();

    expect($approved->refresh()->review_status)->toBe(ReviewStatus::Approved)
        ->and($approved->content_version)->toBe(1);
});

it('refuses to edit a retired statement', function (): void {
    $this->statement->forceFill(['review_status' => ReviewStatus::Retired])->save();

    $this->actingAs($this->admin)
        ->put("/admin/health/statements/{$this->statement->id}", statementPayload($this->statement, ['body' => 'x']))
        ->assertSessionHasErrors('body');

    expect($this->statement->refresh()->body)->toBe('Original body');
});

it('validates regions as two-letter codes and stores them upper case', function (): void {
    $this->actingAs($this->admin)
        ->put("/admin/health/statements/{$this->statement->id}", statementPayload($this->statement, ['regions' => ['BGD']]))
        ->assertSessionHasErrors('regions.0');

    $this->actingAs($this->admin)
        ->put("/admin/health/statements/{$this->statement->id}", statementPayload($this->statement, ['regions' => ['bd', 'BD']]))
        ->assertSessionHasNoErrors();

    expect($this->statement->refresh()->regions)->toBe(['BD']);
});

it('creates and updates a source', function (): void {
    $payload = [
        'slug' => 'test-source',
        'title' => 'Test source',
        'publisher' => 'Test publisher',
        'url' => 'https://example.org/source',
        'source_type' => 'government',
        'trust_tier' => 1,
        'accessed_at' => '2026-12-01',
        'licence_note' => null,
    ];

    $this->actingAs($this->admin)->post('/admin/health/sources', $payload)->assertSessionHasNoErrors();

    $source = HealthSource::query()->where('slug', 'test-source')->firstOrFail();

    $this->actingAs($this->admin)
        ->put("/admin/health/sources/{$source->id}", [...$payload, 'trust_tier' => 4])
        ->assertSessionHasErrors('trust_tier');

    $this->actingAs($this->admin)
        ->put("/admin/health/sources/{$source->id}", [...$payload, 'title' => 'Renamed'])
        ->assertSessionHasNoErrors();

    expect($source->refresh()->title)->toBe('Renamed');
});

it('approves a red flag and returns an edited one to draft', function (): void {
    $this->actingAs($this->admin)->post("/admin/health/red-flags/{$this->flag->id}/approve")->assertSessionHasNoErrors();

    expect($this->flag->refresh()->review_status)->toBe(ReviewStatus::Approved);

    $this->actingAs($this->admin)->put("/admin/health/red-flags/{$this->flag->id}", [
        'label' => 'Edited',
        'description' => $this->flag->description,
        'action_text' => $this->flag->action_text,
        'body_system_id' => null,
        'health_source_id' => $this->flag->health_source_id,
        'regions' => [],
        'bn' => ['label' => 'সম্পাদিত'],
    ])->assertSessionHasNoErrors();

    $this->flag->refresh();

    expect($this->flag->review_status)->toBe(ReviewStatus::Draft)
        ->and($this->flag->label)->toBe('Edited')
        ->and($this->flag->translated('label', 'bn'))->toBe('সম্পাদিত');
});
