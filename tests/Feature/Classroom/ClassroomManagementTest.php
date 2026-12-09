<?php

declare(strict_types=1);

use App\Enums\ClassroomMemberRole;
use App\Enums\UserRole;
use App\Http\Resources\Classroom\RosterEntryResource;
use App\Models\Classroom;
use App\Models\ClassroomMember;
use App\Models\LearningEvent;
use App\Models\User;
use App\Services\Classroom\ClassroomService;
use App\Services\Classroom\RosterService;
use App\Support\I18n\Locale;
use App\Support\I18n\TranslationCatalog;
use Illuminate\Support\Facades\RateLimiter;

/*
| Handover 44, phase 3: creating and running a class, and joining one.
*/

beforeEach(function (): void {
    $this->teacher = User::factory()->create(['role' => UserRole::Teacher, 'name' => 'Ms Rahman']);
    $this->student = User::factory()->create(['name' => 'Ada Student']);
});

function makeClass(User $teacher, array $overrides = []): Classroom
{
    return Classroom::factory()->create(['teacher_id' => $teacher->id, ...$overrides]);
}

it('creates a class with a generated join code', function (): void {
    $this->actingAs($this->teacher)
        ->post('/teach/classes', ['name' => 'Biology 9A', 'description' => 'Morning group'])
        ->assertRedirect();

    $classroom = Classroom::query()->sole();

    expect($classroom->name)->toBe('Biology 9A')
        ->and($classroom->teacher_id)->toBe($this->teacher->id)
        ->and($classroom->join_code)->toMatch('/^[A-HJ-NP-Z2-9]{8}$/')
        ->and($classroom->join_enabled)->toBeTrue();
});

it('validates the class name', function (): void {
    $this->actingAs($this->teacher)->post('/teach/classes', ['name' => ''])->assertSessionHasErrors('name');
});

it('ignores a teacher_id or join_code smuggled into the payload', function (): void {
    $other = User::factory()->create(['role' => UserRole::Teacher]);

    $this->actingAs($this->teacher)->post('/teach/classes', [
        'name' => 'Mine', 'teacher_id' => $other->id, 'join_code' => 'AAAAAAAA',
    ])->assertRedirect();

    expect(Classroom::query()->sole())
        ->teacher_id->toBe($this->teacher->id)
        ->join_code->not->toBe('AAAAAAAA');
});

it('updates and archives a class', function (): void {
    $classroom = makeClass($this->teacher);

    $this->actingAs($this->teacher)
        ->put("/teach/classes/{$classroom->uuid}", ['name' => 'Renamed', 'join_enabled' => false])
        ->assertRedirect();

    expect($classroom->fresh())->name->toBe('Renamed')->join_enabled->toBeFalse();

    $this->actingAs($this->teacher)->delete("/teach/classes/{$classroom->uuid}")->assertRedirect('/teach');

    expect($classroom->fresh()?->archived_at)->not->toBeNull()
        ->and(Classroom::query()->count())->toBe(1);
});

it('lets a student join with a code, case and dashes ignored', function (): void {
    $classroom = makeClass($this->teacher, ['join_code' => 'ABCD2345']);

    $this->actingAs($this->student)->post('/classes/join', ['code' => 'abcd-2345'])
        ->assertRedirect('/classes/join')
        ->assertSessionHasNoErrors();

    $member = ClassroomMember::query()->sole();

    expect($member->classroom_id)->toBe($classroom->id)
        ->and($member->user_id)->toBe($this->student->id)
        ->and($member->role)->toBe(ClassroomMemberRole::Student);
});

it('answers a wrong code with a generic error that names no class', function (): void {
    makeClass($this->teacher, ['join_code' => 'ABCD2345', 'name' => 'Secret Class Name']);

    $response = $this->actingAs($this->student)->from('/classes/join')
        ->post('/classes/join', ['code' => 'ZZZZ9999']);

    $response->assertRedirect('/classes/join')->assertSessionHasErrors('code');

    $message = session('errors')->first('code');

    expect($message)->toBe(__('classroom.join.invalid'))
        ->and($message)->not->toContain('Secret Class Name')
        ->and(ClassroomMember::query()->count())->toBe(0);
});

it('refuses archived and join-disabled classes with the same generic error', function (array $state): void {
    makeClass($this->teacher, ['join_code' => 'ABCD2345', ...$state]);

    $this->actingAs($this->student)->post('/classes/join', ['code' => 'ABCD2345'])
        ->assertSessionHasErrors(['code' => __('classroom.join.invalid')]);

    expect(ClassroomMember::query()->count())->toBe(0);
})->with([
    'archived' => [['archived_at' => now()]],
    'join disabled' => [['join_enabled' => false]],
]);

it('refuses a second join and a full class', function (): void {
    $classroom = makeClass($this->teacher, ['join_code' => 'ABCD2345']);
    $service = app(ClassroomService::class);
    $service->join($this->student, 'ABCD2345');

    $this->actingAs($this->student)->post('/classes/join', ['code' => 'ABCD2345'])
        ->assertSessionHasErrors(['code' => __('classroom.join.already_member')]);

    User::factory()->count(ClassroomService::MAX_STUDENTS - 1)->create()
        ->each(fn (User $user) => $service->join($user, 'ABCD2345'));

    $late = User::factory()->create();
    $this->actingAs($late)->post('/classes/join', ['code' => 'ABCD2345'])
        ->assertSessionHasErrors(['code' => __('classroom.join.full')]);

    expect(ClassroomMember::query()->where('classroom_id', $classroom->id)->count())->toBe(ClassroomService::MAX_STUDENTS);
});

it('rate-limits join attempts to ten a minute per account', function (): void {
    RateLimiter::clear('classroom-join');

    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($this->student)->post('/classes/join', ['code' => 'WRONG'.$i])->assertStatus(302);
    }

    $this->actingAs($this->student)->post('/classes/join', ['code' => 'WRONG'])->assertStatus(429);
});

it('lets a student leave, and 404s a class they are not in', function (): void {
    $classroom = makeClass($this->teacher, ['join_code' => 'ABCD2345']);
    app(ClassroomService::class)->join($this->student, 'ABCD2345');

    $this->actingAs($this->student)->delete("/classes/{$classroom->uuid}/membership")->assertRedirect('/classes/join');
    expect(ClassroomMember::query()->count())->toBe(0);

    $this->actingAs($this->student)->delete("/classes/{$classroom->uuid}/membership")->assertNotFound();
});

it('lets the teacher remove a member, and 404s a non-member', function (): void {
    $classroom = makeClass($this->teacher, ['join_code' => 'ABCD2345']);
    app(ClassroomService::class)->join($this->student, 'ABCD2345');
    $outsider = User::factory()->create();

    $this->actingAs($this->teacher)->delete("/teach/classes/{$classroom->uuid}/members/{$this->student->id}")->assertRedirect();
    expect(ClassroomMember::query()->count())->toBe(0);

    $this->actingAs($this->teacher)->delete("/teach/classes/{$classroom->uuid}/members/{$outsider->id}")->assertNotFound();
});

it('rotates the join code so the old one stops working', function (): void {
    $classroom = makeClass($this->teacher, ['join_code' => 'ABCD2345']);

    $this->actingAs($this->teacher)->post("/teach/classes/{$classroom->uuid}/join-code")->assertRedirect();

    $fresh = $classroom->fresh();
    expect($fresh?->join_code)->not->toBe('ABCD2345')->toMatch('/^[A-HJ-NP-Z2-9]{8}$/');

    $this->actingAs($this->student)->post('/classes/join', ['code' => 'ABCD2345'])
        ->assertSessionHasErrors(['code' => __('classroom.join.invalid')]);
    $this->actingAs($this->student)->post('/classes/join', ['code' => $fresh?->join_code])->assertSessionHasNoErrors();
});

it('builds a roster without email, with last activity', function (): void {
    $classroom = makeClass($this->teacher, ['join_code' => 'ABCD2345']);
    app(ClassroomService::class)->join($this->student, 'ABCD2345');
    LearningEvent::factory()->create(['user_id' => $this->student->id, 'occurred_at' => now()->subHour()]);

    $roster = app(RosterService::class)->roster($classroom);
    $row = (new RosterEntryResource($roster->first()))->resolve();

    expect(array_keys($row))->toBe(['userId', 'displayName', 'role', 'joinedAt', 'lastActiveAt'])
        ->and($row['displayName'])->toBe('Ada Student')
        ->and($row['lastActiveAt'])->not->toBeNull()
        ->and(json_encode($row))->not->toContain($this->student->email);
});

it('renders the class page with the roster and no member email', function (): void {
    $classroom = makeClass($this->teacher, ['join_code' => 'ABCD2345']);
    app(ClassroomService::class)->join($this->student, 'ABCD2345');

    $response = $this->actingAs($this->teacher)->get("/teach/classes/{$classroom->uuid}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Teach/Classes/Show')
            ->where('classroom.joinCode', 'ABCD2345')
            ->where('classroom.memberCount', 1)
            ->has('roster', 1)
            ->where('roster.0.displayName', 'Ada Student')
            ->where('can.manageMembers', true));

    expect(json_encode($response->viewData('page')['props']['roster']))->not->toContain($this->student->email);
});

it('lists a teacher\'s classes on /teach', function (): void {
    makeClass($this->teacher, ['name' => 'Mine']);
    makeClass(User::factory()->create(['role' => UserRole::Teacher]), ['name' => 'Not mine']);

    $this->actingAs($this->teacher)->get('/teach')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Teach/Index')
            ->has('classes', 1)
            ->where('classes.0.name', 'Mine')
            ->where('canManageTeachers', false));
});

it('shows a student their classes with the teacher name only', function (): void {
    makeClass($this->teacher, ['join_code' => 'ABCD2345', 'name' => 'Bio']);
    app(ClassroomService::class)->join($this->student, 'ABCD2345');

    $page = $this->actingAs($this->student)->get('/classes/join')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Classes/Join')
            ->has('classes', 1)
            ->where('classes.0.name', 'Bio')
            ->where('classes.0.teacherName', 'Ms Rahman'))
        ->viewData('page');

    expect(json_encode($page['props']['classes']))
        ->not->toContain($this->teacher->email)
        ->not->toContain('ABCD2345');

    $api = $this->actingAs($this->student)->getJson('/api/v1/classes')->assertOk()->json('data');

    expect($api)->toHaveCount(1)
        ->and(array_keys($api[0]))->toBe(['id', 'name', 'teacherName']);
});

it('ships the classroom UI strings in English and Bangla', function (): void {
    $catalog = app(TranslationCatalog::class);
    $en = array_filter($catalog->strings(Locale::default()), fn (string $key): bool => str_starts_with($key, 'classroom.'), ARRAY_FILTER_USE_KEY);
    $bn = array_filter($catalog->strings(Locale::from('bn')), fn (string $key): bool => str_starts_with($key, 'classroom.'), ARRAY_FILTER_USE_KEY);

    expect($en)->not->toBeEmpty()
        ->and(array_keys($bn))->toEqualCanonicalizing(array_keys($en));

    foreach ($bn as $key => $line) {
        expect($line)->not->toBe($en[$key], "classroom bn string {$key} is untranslated");
    }
});
