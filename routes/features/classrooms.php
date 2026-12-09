<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\TeacherRoleAdminController;
use App\Http\Controllers\Teach\ClassroomController;
use App\Http\Controllers\Teach\LessonController as TeachLessonController;
use App\Http\Controllers\Teach\TeachController;
use App\Http\Controllers\Web\ClassJoinController;
use Illuminate\Support\Facades\Route;

/*
|-------------------------------------------------------------------------------
| Teacher role and classrooms — Handover 44
|-------------------------------------------------------------------------------
|
| `teacher` (EnsureUserIsTeacher, aliased by ClassroomServiceProvider) is the
| coarse gate for /teach; every class and class lesson is still authorized
| against ClassroomPolicy / the teach-lesson abilities in the controller or
| FormRequest, so a teacher cannot reach another teacher's class by URL.
|
| Classes are addressed by uuid, class lessons by slug scoped to their class.
|
*/

Route::middleware(['auth', 'teacher'])
    ->prefix('teach')
    ->name('teach.')
    ->group(function (): void {
        Route::get('/', [TeachController::class, 'index'])->name('index');

        Route::get('/classes/create', [ClassroomController::class, 'create'])->name('classes.create');
        Route::post('/classes', [ClassroomController::class, 'store'])->name('classes.store');

        Route::prefix('/classes/{classroom:uuid}')->whereUuid('classroom')->group(function (): void {
            Route::get('/', [ClassroomController::class, 'show'])->name('classes.show');
            Route::put('/', [ClassroomController::class, 'update'])->name('classes.update');
            Route::delete('/', [ClassroomController::class, 'destroy'])->name('classes.destroy');
            Route::post('/join-code', [ClassroomController::class, 'rotateJoinCode'])->name('classes.join-code');
            Route::delete('/members/{user}', [ClassroomController::class, 'destroyMember'])
                ->whereNumber('user')
                ->name('classes.members.destroy');

            Route::get('/lessons', [TeachLessonController::class, 'index'])->name('lessons.index');
            Route::get('/lessons/create', [TeachLessonController::class, 'create'])->name('lessons.create');
            Route::post('/lessons', [TeachLessonController::class, 'store'])->name('lessons.store');

            Route::prefix('/lessons/{lesson:slug}')
                ->where(['lesson' => '[a-z0-9-]+'])
                ->scopeBindings()
                ->group(function (): void {
                    Route::get('/edit', [TeachLessonController::class, 'edit'])->name('lessons.edit');
                    Route::put('/', [TeachLessonController::class, 'update'])->name('lessons.update');
                    Route::delete('/', [TeachLessonController::class, 'destroy'])->name('lessons.destroy');
                });
        });
    });

Route::middleware('auth')->group(function (): void {
    Route::get('/classes/join', [ClassJoinController::class, 'create'])->name('classes.join');
    Route::post('/classes/join', [ClassJoinController::class, 'store'])
        ->middleware('throttle:classroom-join')
        ->name('classes.join.store');
    Route::delete('/classes/{classroom:uuid}/membership', [ClassJoinController::class, 'destroy'])
        ->whereUuid('classroom')
        ->name('classes.leave');
});

Route::prefix('api/v1')
    ->name('api.v1.')
    ->middleware(['auth', 'throttle:api'])
    ->group(function (): void {
        Route::get('/classes', [ClassJoinController::class, 'index'])->name('classes.index');
    });

/*
| Admin: the only place an account becomes a teacher. `auth` then `admin`,
| as in routes/features/admin.php.
*/
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/teachers', [TeacherRoleAdminController::class, 'index'])->name('teachers.index');
        Route::put('/users/{user}/role', [TeacherRoleAdminController::class, 'update'])
            ->whereNumber('user')
            ->name('users.role');
    });
