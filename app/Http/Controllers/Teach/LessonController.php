<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teach;

use App\Enums\DifficultyPreference;
use App\Enums\LessonStatus;
use App\Enums\LessonStepType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Classroom\StoreTeacherLessonRequest;
use App\Http\Requests\Classroom\UpdateTeacherLessonRequest;
use App\Http\Resources\Admin\AdminLessonResource;
use App\Http\Resources\Classroom\TeacherLessonResource;
use App\Models\Classroom;
use App\Models\Lesson;
use App\Services\Classroom\TeacherLessonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A teacher's class lessons (handover 44).
 *
 * `{lesson}` is scope-bound to `{classroom}`, so a lesson from another class
 * is a 404 before any policy runs; the `teach-lesson.*` abilities then decide
 * who may edit (the author or the class owner, never a curriculum lesson).
 */
final class LessonController extends Controller
{
    public function __construct(private readonly TeacherLessonService $lessons) {}

    public function index(Classroom $classroom): Response
    {
        Gate::authorize('view', $classroom);

        return Inertia::render('Teach/Lessons/Index', [
            'classroom' => ['uuid' => $classroom->uuid, 'name' => $classroom->name],
            'lessons' => TeacherLessonResource::collection($this->lessons->lessonsFor($classroom))->resolve(),
            'canCreate' => Gate::allows('teach-lesson.create', $classroom),
        ]);
    }

    public function create(Classroom $classroom): Response
    {
        Gate::authorize('teach-lesson.create', $classroom);

        return Inertia::render('Teach/Lessons/Edit', [
            'classroom' => ['uuid' => $classroom->uuid, 'name' => $classroom->name],
            'lesson' => null,
            'options' => $this->formOptions(),
        ]);
    }

    public function store(StoreTeacherLessonRequest $request, Classroom $classroom): RedirectResponse
    {
        $lesson = $this->lessons->create($request->actor(), $classroom, $request->lessonData());

        return redirect()
            ->route('teach.lessons.edit', [$classroom, $lesson])
            ->with('success', __('classroom.flash.lesson_created', ['name' => $lesson->title]));
    }

    public function edit(Classroom $classroom, Lesson $lesson): Response
    {
        Gate::authorize('teach-lesson.update', $lesson);

        return Inertia::render('Teach/Lessons/Edit', [
            'classroom' => ['uuid' => $classroom->uuid, 'name' => $classroom->name],
            'lesson' => (new AdminLessonResource($lesson->loadMissing('organ')))->resolve(),
            'options' => $this->formOptions(),
        ]);
    }

    public function update(UpdateTeacherLessonRequest $request, Classroom $classroom, Lesson $lesson): RedirectResponse
    {
        $this->lessons->update($request->actor(), $lesson, $request->lessonData());

        return redirect()
            ->route('teach.lessons.edit', [$classroom, $lesson])
            ->with('success', __('classroom.flash.lesson_saved'));
    }

    public function destroy(Classroom $classroom, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('teach-lesson.delete', $lesson);

        $title = $lesson->title;
        $this->lessons->delete($lesson);

        return redirect()
            ->route('teach.lessons.index', $classroom)
            ->with('success', __('classroom.flash.lesson_deleted', ['name' => $title]));
    }

    /**
     * The same option shape the admin lesson editor reads.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'organs' => $this->lessons->organOptions(App::getLocale()),
            'difficulties' => array_map(
                static fn (DifficultyPreference $case): array => ['value' => $case->value, 'label' => $case->label()],
                DifficultyPreference::cases(),
            ),
            'stepTypes' => array_map(
                static fn (LessonStepType $case): array => ['value' => $case->value, 'label' => $case->label()],
                LessonStepType::cases(),
            ),
            'statuses' => LessonStatus::values(),
        ];
    }
}
