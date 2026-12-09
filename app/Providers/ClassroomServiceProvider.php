<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Middleware\EnsureUserIsTeacher;
use App\Models\Classroom;
use App\Models\User;
use App\Policies\ClassroomPolicy;
use App\Policies\TeacherLessonPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Handover 44: the teacher role and classrooms.
 *
 * Registers the `teacher` middleware alias here rather than in
 * bootstrap/app.php (docs/handovers/final-prd-program.md §8.3), the classroom
 * policy, the class-lesson abilities, the `view-student-learning` gate that
 * handovers 45, 46 and 49 must use, and the join rate limiter.
 */
final class ClassroomServiceProvider extends ServiceProvider
{
    public function boot(Router $router): void
    {
        $router->aliasMiddleware('teacher', EnsureUserIsTeacher::class);

        Gate::policy(Classroom::class, ClassroomPolicy::class);

        Gate::define('teach-lesson.create', [TeacherLessonPolicy::class, 'create']);
        Gate::define('teach-lesson.view', [TeacherLessonPolicy::class, 'view']);
        Gate::define('teach-lesson.update', [TeacherLessonPolicy::class, 'update']);
        Gate::define('teach-lesson.delete', [TeacherLessonPolicy::class, 'delete']);

        // A teacher may see a student's in-product learning data only for a
        // class they teach, and only if that student is a member of it.
        Gate::define(
            'view-student-learning',
            static fn (User $teacher, User $student, Classroom $classroom): bool => ClassroomPolicy::teaches($teacher, $classroom)
                && ClassroomPolicy::hasStudent($classroom, $student),
        );

        // Only an admin changes roles, and never another admin's.
        Gate::define(
            'manage-teacher-role',
            static fn (User $actor, ?User $target = null): bool => $actor->isAdmin()
                && ($target === null || ! $target->isAdmin()),
        );

        // Join codes are guessable in principle; ten tries a minute per
        // account makes guessing one pointless.
        RateLimiter::for('classroom-join', static fn (Request $request): Limit => Limit::perMinute(10)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip() ?? Str::random(8))));
    }
}
