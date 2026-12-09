<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\ClassroomMember;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\User;
use Database\Seeders\ClassroomDemoSeeder;
use Database\Seeders\PlatformSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->seed(PlatformSeeder::class);
    Organ::factory()->published()->create(['slug' => 'heart']);
});

it('seeds a teacher, one class, the demo student and a class lesson', function (): void {
    $this->seed(ClassroomDemoSeeder::class);

    $teacher = User::query()->where('email', ClassroomDemoSeeder::TEACHER_EMAIL)->sole();
    $classroom = Classroom::query()->sole();
    $lesson = Lesson::query()->where('slug', ClassroomDemoSeeder::LESSON_SLUG)->sole();

    expect($teacher->role)->toBe(UserRole::Teacher)
        ->and(Hash::check('password', $teacher->password))->toBeTrue()
        ->and($classroom->teacher_id)->toBe($teacher->id)
        ->and($classroom->join_code)->toBe(ClassroomDemoSeeder::JOIN_CODE)
        ->and(ClassroomMember::query()->sole()->user->email)->toBe(ClassroomDemoSeeder::STUDENT_EMAIL)
        ->and($lesson->classroom_id)->toBe($classroom->id)
        ->and($lesson->author_id)->toBe($teacher->id);

    $student = User::query()->where('email', ClassroomDemoSeeder::STUDENT_EMAIL)->sole();
    $this->actingAs($student)->get('/lessons/'.ClassroomDemoSeeder::LESSON_SLUG)->assertOk();
    $this->actingAs($teacher)->get('/teach')->assertOk();
});

it('is idempotent', function (): void {
    $this->seed(ClassroomDemoSeeder::class);
    $this->seed(ClassroomDemoSeeder::class);

    expect(User::query()->where('email', ClassroomDemoSeeder::TEACHER_EMAIL)->count())->toBe(1)
        ->and(Classroom::query()->count())->toBe(1)
        ->and(ClassroomMember::query()->count())->toBe(1)
        ->and(Lesson::query()->where('slug', ClassroomDemoSeeder::LESSON_SLUG)->count())->toBe(1);
});
