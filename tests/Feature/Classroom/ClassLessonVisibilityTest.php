<?php

declare(strict_types=1);

use App\Enums\ClassroomMemberRole;
use App\Enums\LessonStatus;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\ClassroomMember;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Organ;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/*
| Handover 44, phase 4: class-scoped lessons. A class lesson is visible to
| the class only; the public library, search and every other public lesson
| query behave exactly as before.
*/

function joinAs(Classroom $classroom, User $user, ClassroomMemberRole $role = ClassroomMemberRole::Student): void
{
    ClassroomMember::query()->create(['classroom_id' => $classroom->id, 'user_id' => $user->id, 'role' => $role, 'joined_at' => now()]);
}

function classLesson(Classroom $classroom, Organ $organ, LessonStatus $status = LessonStatus::Published): Lesson
{
    $lesson = Lesson::factory()->for($organ)->withSteps(4)->create(['status' => $status, 'slug' => 'class-lesson-'.$classroom->id.'-'.$status->value]);
    $lesson->classroom_id = $classroom->id;
    $lesson->author_id = $classroom->teacher_id;
    $lesson->save();

    return $lesson;
}

/**
 * @return list<string>
 */
function librarySlugs(User $user): array
{
    $page = test()->actingAs($user)->get('/lessons')->assertOk()->viewData('page');

    return array_column($page['props']['lessons'], 'slug');
}

beforeEach(function (): void {
    $this->organ = Organ::factory()->published()->create();
    $this->public = Lesson::factory()->published()->for($this->organ)->create(['slug' => 'public-heart']);
    $this->teacher = User::factory()->create(['role' => UserRole::Teacher]);
    $this->otherTeacher = User::factory()->create(['role' => UserRole::Teacher]);
    $this->member = User::factory()->create();
    $this->outsider = User::factory()->create();
    $this->admin = User::factory()->admin()->create();
    $this->classroom = Classroom::factory()->create(['teacher_id' => $this->teacher->id]);
    joinAs($this->classroom, $this->member);
});

it('keeps the public lesson list unchanged for members and non-members', function (): void {
    $before = ['outsider' => librarySlugs($this->outsider), 'member' => librarySlugs($this->member)];

    classLesson($this->classroom, $this->organ);
    classLesson($this->classroom, $this->organ, LessonStatus::Draft);

    expect(librarySlugs($this->outsider))->toBe($before['outsider'])->toBe(['public-heart'])
        ->and(librarySlugs($this->member))->toBe($before['member'])
        ->and(Lesson::query()->published()->pluck('slug')->all())->toBe(['public-heart']);
});

it('keeps class lessons out of search', function (): void {
    $lesson = classLesson($this->classroom, $this->organ);

    $search = fn (string $term): string => (string) json_encode(
        $this->actingAs($this->member)->getJson('/api/v1/search?q='.urlencode($term))->assertOk()->json(),
    );

    // Positive control: search does find a public lesson by its title.
    expect($search($this->public->title))->toContain($this->public->slug)
        ->and($search($lesson->title))->not->toContain($lesson->slug);
});

it('shows a class lesson to the class only', function (): void {
    $lesson = classLesson($this->classroom, $this->organ);
    $coTeacher = User::factory()->create(['role' => UserRole::Teacher]);
    joinAs($this->classroom, $coTeacher, ClassroomMemberRole::CoTeacher);

    foreach (['member' => $this->member, 'teacher' => $this->teacher, 'co-teacher' => $coTeacher, 'admin' => $this->admin] as $who => $user) {
        $this->actingAs($user)->get("/lessons/{$lesson->slug}")->assertOk("{$who} could not read the class lesson");
    }

    foreach (['outsider' => $this->outsider, 'other teacher' => $this->otherTeacher] as $who => $user) {
        $this->actingAs($user)->get("/lessons/{$lesson->slug}")->assertNotFound("{$who} could read the class lesson");
        $this->actingAs($user)->getJson("/api/v1/lessons/{$lesson->slug}")->assertNotFound();
        $this->actingAs($user)->postJson("/api/v1/lessons/{$lesson->slug}/complete")->assertNotFound();
    }
});

it('hides draft class lessons and the lessons of archived classes from students', function (): void {
    $draft = classLesson($this->classroom, $this->organ, LessonStatus::Draft);
    $this->actingAs($this->member)->get("/lessons/{$draft->slug}")->assertNotFound();

    $published = classLesson($this->classroom, $this->organ);
    $this->classroom->archived_at = now();
    $this->classroom->save();

    $this->actingAs($this->member)->get("/lessons/{$published->slug}")->assertNotFound();
});

it('lets a member record progress on a class lesson', function (): void {
    $lesson = classLesson($this->classroom, $this->organ);

    $this->actingAs($this->member)->postJson("/api/v1/lessons/{$lesson->slug}/progress", ['stepIndex' => 1])->assertSuccessful();
    $this->actingAs($this->member)->postJson("/api/v1/lessons/{$lesson->slug}/complete")->assertSuccessful();

    expect(LessonProgress::query()->where('user_id', $this->member->id)->sole()->progress_percent)->toBe(100);
});

it('lists published class lessons on the student class page', function (): void {
    $published = classLesson($this->classroom, $this->organ);
    classLesson($this->classroom, $this->organ, LessonStatus::Draft);

    $this->actingAs($this->member)->get('/classes/join')
        ->assertInertia(fn ($page) => $page
            ->has('classes.0.lessons', 1)
            ->where('classes.0.lessons.0.slug', $published->slug));
});

it('creates a class lesson with authorship from the session, never the payload', function (): void {
    $other = Classroom::factory()->create(['teacher_id' => $this->otherTeacher->id]);

    $this->actingAs($this->teacher)->post("/teach/classes/{$this->classroom->uuid}/lessons", [
        'organ_id' => $this->organ->id,
        'slug' => 'my-class-heart',
        'title' => 'Our heart lesson',
        'objective' => 'Name the chambers.',
        'difficulty' => 'beginner',
        'estimated_minutes' => 10,
        'status' => 'published',
        'content' => ['steps' => [['type' => 'explanation', 'title' => 'Intro', 'body' => 'Hello']]],
        'classroom_id' => $other->id,
        'author_id' => $this->otherTeacher->id,
    ])->assertRedirect("/teach/classes/{$this->classroom->uuid}/lessons/my-class-heart/edit");

    $lesson = Lesson::query()->where('slug', 'my-class-heart')->sole();

    expect($lesson->classroom_id)->toBe($this->classroom->id)
        ->and($lesson->author_id)->toBe($this->teacher->id)
        ->and($lesson->status)->toBe(LessonStatus::Published);

    $this->actingAs($this->member)->get('/lessons/my-class-heart')->assertOk();
});

it('validates a class lesson with the admin editor rules', function (): void {
    $this->actingAs($this->teacher)->post("/teach/classes/{$this->classroom->uuid}/lessons", [
        'organ_id' => $this->organ->id,
        'slug' => 'Bad Slug',
        'title' => '',
        'status' => 'published',
        'content' => ['steps' => []],
    ])->assertSessionHasErrors(['slug', 'title', 'objective', 'difficulty', 'estimated_minutes', 'content.steps']);
});

it('lets the author edit and delete, but not another teacher', function (): void {
    $lesson = classLesson($this->classroom, $this->organ);
    $base = "/teach/classes/{$this->classroom->uuid}/lessons/{$lesson->slug}";
    $payload = [
        'organ_id' => $this->organ->id, 'slug' => $lesson->slug, 'title' => 'Edited', 'objective' => 'x',
        'difficulty' => 'beginner', 'estimated_minutes' => 5, 'status' => 'draft',
        'content' => ['steps' => [['type' => 'explanation', 'title' => 'One']]],
    ];

    $this->actingAs($this->otherTeacher)->get("{$base}/edit")->assertForbidden();
    $this->actingAs($this->otherTeacher)->put($base, $payload)->assertForbidden();
    $this->actingAs($this->otherTeacher)->delete($base)->assertForbidden();
    $this->actingAs($this->member)->put($base, $payload)->assertForbidden();

    $this->actingAs($this->teacher)->get("{$base}/edit")->assertOk()->assertInertia(fn ($page) => $page->component('Teach/Lessons/Edit'));
    $this->actingAs($this->teacher)->put($base, $payload)->assertRedirect();
    expect($lesson->fresh()?->title)->toBe('Edited');

    $this->actingAs($this->teacher)->delete($base)->assertRedirect("/teach/classes/{$this->classroom->uuid}/lessons");
    expect(Lesson::query()->whereKey($lesson->id)->exists())->toBeFalse();
});

it('never lets a teacher edit a curriculum lesson', function (): void {
    $base = "/teach/classes/{$this->classroom->uuid}/lessons/{$this->public->slug}";

    // Scope-bound to the class, so a curriculum slug is not found under it.
    $this->actingAs($this->teacher)->get("{$base}/edit")->assertNotFound();
    $this->actingAs($this->teacher)->put($base, ['title' => 'Hijacked'])->assertNotFound();
    $this->actingAs($this->teacher)->delete($base)->assertNotFound();

    // And the ability itself refuses, even for an admin.
    foreach ([$this->teacher, $this->admin] as $user) {
        expect(Gate::forUser($user)->allows('teach-lesson.update', $this->public))->toBeFalse()
            ->and(Gate::forUser($user)->allows('teach-lesson.delete', $this->public))->toBeFalse();
    }

    expect($this->public->fresh()?->title)->not->toBe('Hijacked');
});

it('evaluates the teach-lesson abilities as a matrix', function (): void {
    $lesson = classLesson($this->classroom, $this->organ);
    $coTeacher = User::factory()->create(['role' => UserRole::Teacher]);
    joinAs($this->classroom, $coTeacher, ClassroomMemberRole::CoTeacher);

    $matrix = [
        // [user, view, update, create in class]
        'owner' => [$this->teacher, true, true, true],
        'co-teacher' => [$coTeacher, true, false, true],
        'admin' => [$this->admin, true, true, true],
        'member' => [$this->member, true, false, false],
        'outsider' => [$this->outsider, false, false, false],
        'other teacher' => [$this->otherTeacher, false, false, false],
    ];

    foreach ($matrix as $who => [$user, $view, $update, $create]) {
        $gate = Gate::forUser($user);

        expect($gate->allows('teach-lesson.view', $lesson))->toBe($view, "{$who} view")
            ->and($gate->allows('teach-lesson.update', $lesson))->toBe($update, "{$who} update")
            ->and($gate->allows('teach-lesson.create', $this->classroom))->toBe($create, "{$who} create");
    }

    $this->teacher->role = UserRole::Student;
    $this->teacher->save();

    expect(Gate::forUser($this->teacher->fresh())->allows('teach-lesson.update', $lesson))->toBeFalse();
});

it('scopes visibleTo to public lessons plus the reader\'s classes', function (): void {
    $mine = classLesson($this->classroom, $this->organ);
    $otherClass = Classroom::factory()->create(['teacher_id' => $this->otherTeacher->id]);
    $theirs = classLesson($otherClass, $this->organ);

    $visible = fn (User $user): array => Lesson::query()->visibleTo($user)->orderBy('id')->pluck('slug')->all();

    expect($visible($this->member))->toBe([$this->public->slug, $mine->slug])
        ->and($visible($this->outsider))->toBe([$this->public->slug])
        ->and($visible($this->teacher))->toBe([$this->public->slug, $mine->slug])
        ->and($visible($this->otherTeacher))->toBe([$this->public->slug, $theirs->slug])
        ->and($visible($this->admin))->toHaveCount(3);
});
