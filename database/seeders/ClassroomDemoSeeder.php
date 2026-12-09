<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ClassroomMemberRole;
use App\Enums\DifficultyPreference;
use App\Enums\EducationLevel;
use App\Enums\LessonStatus;
use App\Enums\LessonStepType;
use App\Enums\OrganStatus;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\ClassroomMember;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Handover 44: a demo teacher with one class, the demo student enrolled, and
 * one published class lesson.
 *
 * Idempotent: every row is found by a natural key first, so `db:seed` twice
 * leaves one teacher, one class, one membership and one class lesson.
 * Runs after DemoSeeder, which guarantees the demo student and the organs.
 */
final class ClassroomDemoSeeder extends Seeder
{
    public const TEACHER_EMAIL = 'teacher@anatolab.test';

    public const STUDENT_EMAIL = 'student@anatolab.test';

    public const CLASS_NAME = 'Demo Biology Class';

    /** Fixed so the demo can be walked without reading it off the screen. */
    public const JOIN_CODE = 'ANATLAB9';

    public const LESSON_SLUG = 'demo-class-heart-chambers';

    public function run(): void
    {
        $teacher = User::query()->firstOrCreate(
            ['email' => self::TEACHER_EMAIL],
            [
                'name' => 'Demo Teacher',
                'password' => Hash::make('password'),
                'education_level' => EducationLevel::Advanced,
                'difficulty_preference' => DifficultyPreference::Intermediate,
                'email_verified_at' => now(),
            ],
        );

        // Role is never mass-assigned (User::$fillable), so set it explicitly.
        if ($teacher->role !== UserRole::Teacher) {
            $teacher->role = UserRole::Teacher;
            $teacher->save();
        }

        $classroom = Classroom::query()
            ->where('teacher_id', $teacher->id)
            ->where('name', self::CLASS_NAME)
            ->first();

        if ($classroom === null) {
            $classroom = new Classroom([
                'name' => self::CLASS_NAME,
                'description' => 'A demo class for walking through the teacher tools.',
                'join_enabled' => true,
            ]);
            $classroom->teacher_id = $teacher->id;
            $classroom->join_code = self::JOIN_CODE;
            $classroom->save();
        }

        $student = User::query()->where('email', self::STUDENT_EMAIL)->first();

        if ($student instanceof User) {
            ClassroomMember::query()->firstOrCreate(
                ['classroom_id' => $classroom->id, 'user_id' => $student->id],
                ['role' => ClassroomMemberRole::Student, 'joined_at' => now()],
            );
        }

        $this->seedClassLesson($classroom, $teacher);
    }

    private function seedClassLesson(Classroom $classroom, User $teacher): void
    {
        $organ = Organ::query()->where('slug', 'heart')->where('status', OrganStatus::Published)->first()
            ?? Organ::query()->where('status', OrganStatus::Published)->orderBy('id')->first();

        if ($organ === null || Lesson::query()->where('slug', self::LESSON_SLUG)->exists()) {
            return;
        }

        $lesson = new Lesson([
            'organ_id' => $organ->id,
            'slug' => self::LESSON_SLUG,
            'title' => 'Class lesson: the four chambers',
            'description' => 'A short lesson written for this class only.',
            'objective' => 'Name the four chambers of the heart and say which side pumps to the body.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 5,
            'content' => ['steps' => [
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Two sides, four rooms',
                    'body' => 'The heart has two atria on top and two ventricles below. The right side pumps to the lungs; the left side pumps to the body.',
                ],
            ]],
            'status' => LessonStatus::Published,
        ]);
        $lesson->classroom_id = $classroom->id;
        $lesson->author_id = $teacher->id;
        $lesson->save();
    }
}
