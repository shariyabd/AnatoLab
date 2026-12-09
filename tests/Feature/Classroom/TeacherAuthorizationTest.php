<?php

declare(strict_types=1);

use App\Enums\ClassroomMemberRole;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\ClassroomMember;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/*
| Handover 44, phase 2: who may reach what. Role × action, through HTTP, plus
| the `view-student-learning` gate that handovers 45, 46 and 49 build on.
*/

function teacherAccount(): User
{
    return User::factory()->create(['role' => UserRole::Teacher]);
}

function enrol(Classroom $classroom, User $user, ClassroomMemberRole $role = ClassroomMemberRole::Student): void
{
    ClassroomMember::query()->create([
        'classroom_id' => $classroom->id,
        'user_id' => $user->id,
        'role' => $role,
        'joined_at' => now(),
    ]);
}

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->create();
    $this->student = User::factory()->create();
    $this->owner = teacherAccount();
    $this->otherTeacher = teacherAccount();
    $this->classroom = Classroom::factory()->create(['teacher_id' => $this->owner->id]);
    enrol($this->classroom, $this->student);
});

/**
 * @return list<array{0: string, 1: string}>
 */
function classroomActions(Classroom $classroom, User $member): array
{
    return [
        ['get', "/teach/classes/{$classroom->uuid}"],
        ['put', "/teach/classes/{$classroom->uuid}"],
        ['delete', "/teach/classes/{$classroom->uuid}"],
        ['post', "/teach/classes/{$classroom->uuid}/join-code"],
        ['delete', "/teach/classes/{$classroom->uuid}/members/{$member->id}"],
        ['get', "/teach/classes/{$classroom->uuid}/lessons"],
        ['get', "/teach/classes/{$classroom->uuid}/lessons/create"],
        ['post', "/teach/classes/{$classroom->uuid}/lessons"],
    ];
}

it('gives a student 403 on the teacher area', function (): void {
    $this->actingAs($this->student)->get('/teach')->assertForbidden();
    $this->actingAs($this->student)->get('/teach/classes/create')->assertForbidden();
    $this->actingAs($this->student)->post('/teach/classes', ['name' => 'Nope'])->assertForbidden();

    foreach (classroomActions($this->classroom, $this->student) as [$verb, $url]) {
        $this->actingAs($this->student)->call(strtoupper($verb), $url, ['name' => 'X'])
            ->assertForbidden("{$verb} {$url} was reachable by a student");
    }
});

it('sends a guest to the login page', function (): void {
    $this->get('/teach')->assertRedirect('/login');
    $this->get('/classes/join')->assertRedirect('/login');
    $this->put("/admin/users/{$this->student->id}/role", ['role' => 'teacher'])->assertRedirect('/login');
});

it('lets a teacher and an admin into the teacher area', function (): void {
    $this->actingAs($this->owner)->get('/teach')->assertOk();
    $this->actingAs($this->admin)->get('/teach')->assertOk();
});

it('gives a teacher 403 on every action against another teacher\'s class', function (): void {
    foreach (classroomActions($this->classroom, $this->student) as [$verb, $url]) {
        $this->actingAs($this->otherTeacher)->call(strtoupper($verb), $url, ['name' => 'Taken over'])
            ->assertForbidden("{$verb} {$url} was reachable by another teacher");
    }

    expect($this->classroom->fresh()?->name)->not->toBe('Taken over')
        ->and($this->classroom->fresh()?->archived_at)->toBeNull();
});

it('lets the owner, a co-teacher and an admin open the class', function (): void {
    $coTeacher = teacherAccount();
    enrol($this->classroom, $coTeacher, ClassroomMemberRole::CoTeacher);

    foreach ([$this->owner, $coTeacher, $this->admin] as $user) {
        $this->actingAs($user)->get("/teach/classes/{$this->classroom->uuid}")->assertOk();
    }
});

it('lets only an admin change a role', function (): void {
    $target = User::factory()->create();

    foreach ([$this->student, $this->owner] as $user) {
        $this->actingAs($user)->put("/admin/users/{$target->id}/role", ['role' => 'teacher'])->assertNotFound();
        $this->actingAs($user)->get('/admin/teachers')->assertNotFound();
    }

    expect($target->fresh()?->role)->toBe(UserRole::Student);

    $this->actingAs($this->admin)->put("/admin/users/{$target->id}/role", ['role' => 'teacher'])->assertRedirect();

    expect($target->fresh()?->role)->toBe(UserRole::Teacher);
});

it('never grants or removes the admin role through the teacher route', function (): void {
    $target = User::factory()->create();
    $otherAdmin = User::factory()->admin()->create();

    $this->actingAs($this->admin)->put("/admin/users/{$target->id}/role", ['role' => 'admin'])
        ->assertSessionHasErrors('role');
    $this->actingAs($this->admin)->put("/admin/users/{$otherAdmin->id}/role", ['role' => 'student'])
        ->assertForbidden();

    expect($target->fresh()?->role)->toBe(UserRole::Student)
        ->and($otherAdmin->fresh()?->role)->toBe(UserRole::Admin);
});

it('renders the admin teacher page for an admin', function (): void {
    $this->actingAs($this->admin)->get('/admin/teachers?search='.urlencode($this->owner->name))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Teachers/Index')
            ->where('accounts.data.0.id', $this->owner->id)
            ->where('accounts.data.0.role', 'teacher')
            ->where('accounts.data.0.classCount', 1));
});

it('keeps a demoted teacher\'s classes but locks them out', function (): void {
    $this->actingAs($this->admin)->put("/admin/users/{$this->owner->id}/role", ['role' => 'student'])->assertRedirect();

    expect($this->classroom->fresh()?->teacher_id)->toBe($this->owner->id);

    $this->actingAs($this->owner->fresh())->get('/teach')->assertForbidden();
    expect(Gate::forUser($this->owner->fresh())->allows('view', $this->classroom->fresh()))->toBeFalse();
});

it('lets an admin reassign a demoted teacher\'s classes', function (): void {
    $this->actingAs($this->admin)->put("/admin/users/{$this->owner->id}/role", [
        'role' => 'student',
        'reassign_to' => $this->otherTeacher->id,
    ])->assertRedirect();

    expect($this->classroom->fresh()?->teacher_id)->toBe($this->otherTeacher->id);
    $this->actingAs($this->otherTeacher)->get("/teach/classes/{$this->classroom->uuid}")->assertOk();
});

it('refuses to reassign classes to an account that is not a teacher', function (): void {
    $this->actingAs($this->admin)->put("/admin/users/{$this->owner->id}/role", [
        'role' => 'student',
        'reassign_to' => $this->student->id,
    ])->assertSessionHasErrors('reassign_to');

    expect($this->owner->fresh()?->role)->toBe(UserRole::Teacher);
});

it('allows view-student-learning only for a teacher of the class and a student member of it', function (): void {
    $outsider = User::factory()->create();
    $otherClass = Classroom::factory()->create(['teacher_id' => $this->otherTeacher->id]);
    $coTeacher = teacherAccount();
    enrol($this->classroom, $coTeacher, ClassroomMemberRole::CoTeacher);

    $can = fn (User $teacher, User $student, Classroom $classroom): bool => Gate::forUser($teacher)
        ->allows('view-student-learning', [$student, $classroom]);

    expect($can($this->owner, $this->student, $this->classroom))->toBeTrue()
        ->and($can($coTeacher, $this->student, $this->classroom))->toBeTrue()
        ->and($can($this->admin, $this->student, $this->classroom))->toBeTrue()
        // Negative cases: another teacher, another class, a non-member, a co-teacher as "student".
        ->and($can($this->otherTeacher, $this->student, $this->classroom))->toBeFalse()
        ->and($can($this->otherTeacher, $this->student, $otherClass))->toBeFalse()
        ->and($can($this->owner, $outsider, $this->classroom))->toBeFalse()
        ->and($can($this->owner, $coTeacher, $this->classroom))->toBeFalse()
        ->and($can($this->student, $this->student, $this->classroom))->toBeFalse();

    $this->owner->role = UserRole::Student;
    $this->owner->save();

    expect($can($this->owner->fresh(), $this->student, $this->classroom))->toBeFalse();
});
