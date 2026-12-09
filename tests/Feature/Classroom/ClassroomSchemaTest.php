<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\EducationLevel;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\ClassroomMember;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

it('creates the classroom tables and the lesson columns', function (): void {
    expect(Schema::hasColumns('classrooms', [
        'id', 'uuid', 'teacher_id', 'name', 'description', 'join_code', 'join_enabled', 'archived_at', 'created_at', 'updated_at',
    ]))->toBeTrue()
        ->and(Schema::hasColumns('classroom_members', ['id', 'classroom_id', 'user_id', 'role', 'joined_at']))->toBeTrue()
        ->and(Schema::hasColumns('lessons', ['classroom_id', 'author_id']))->toBeTrue();
});

it('enforces one membership per class and account', function (): void {
    $classroom = Classroom::factory()->create();
    $student = User::factory()->create();

    ClassroomMember::query()->create(['classroom_id' => $classroom->id, 'user_id' => $student->id, 'role' => 'student', 'joined_at' => now()]);
    ClassroomMember::query()->create(['classroom_id' => $classroom->id, 'user_id' => $student->id, 'role' => 'student', 'joined_at' => now()]);
})->throws(QueryException::class);

it('defaults a class to joinable and fills its uuid', function (): void {
    $classroom = Classroom::factory()->create();

    expect($classroom->fresh()?->join_enabled)->toBeTrue()
        ->and($classroom->uuid)->toBeString()->toHaveLength(36)
        ->and($classroom->getRouteKey())->toBe($classroom->uuid);
});

it('relates users, classes and lessons both ways', function (): void {
    $classroom = Classroom::factory()->create();
    $student = User::factory()->create();
    ClassroomMember::query()->create(['classroom_id' => $classroom->id, 'user_id' => $student->id, 'role' => 'student', 'joined_at' => now()]);

    $lesson = Lesson::factory()->create();
    $lesson->classroom_id = $classroom->id;
    $lesson->author_id = $classroom->teacher_id;
    $lesson->save();

    expect($classroom->teacher->isTeacher())->toBeTrue()
        ->and($classroom->teacher->classroomsTaught->modelKeys())->toBe([$classroom->id])
        ->and($student->classrooms->modelKeys())->toBe([$classroom->id])
        ->and($student->classroomMemberships)->toHaveCount(1)
        ->and($lesson->fresh()?->classroom?->is($classroom))->toBeTrue()
        ->and($lesson->fresh()?->author?->is($classroom->teacher))->toBeTrue();
});

it('keeps existing lessons public: classroom_id defaults to null', function (): void {
    expect(Lesson::factory()->create()->fresh()?->classroom_id)->toBeNull();
});

it('never lets a registration payload create a teacher', function (): void {
    $this->post('/register', [
        'name' => 'Mallory',
        'email' => 'mallory-teacher@example.test',
        'password' => 'a-long-enough-password',
        'password_confirmation' => 'a-long-enough-password',
        'education_level' => EducationLevel::HighSchool->value,
        'difficulty_preference' => DifficultyPreference::Beginner->value,
        'role' => UserRole::Teacher->value,
    ])->assertRedirect('/dashboard');

    expect(User::query()->where('email', 'mallory-teacher@example.test')->sole()->role)
        ->toBe(UserRole::Student);
});

it('keeps role out of the registration rules and the fillable list', function (): void {
    expect(array_keys((new App\Http\Requests\Auth\RegisterRequest)->rules()))->not->toContain('role')
        ->and((new User)->getFillable())->not->toContain('role');
});
