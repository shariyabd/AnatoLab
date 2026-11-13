<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\DifficultyPreference;
use App\Enums\LessonStatus;
use App\Enums\LessonStepType;
use App\Enums\OrganStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLessonRequest;
use App\Http\Requests\Admin\TranslationRules;
use App\Http\Requests\Admin\UpdateLessonRequest;
use App\Http\Resources\Admin\AdminLessonResource;
use App\Models\Lesson;
use App\Services\Admin\AdminLookupService;
use App\Services\Admin\ContentTranslationService;
use App\Services\Lessons\LessonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Lesson CRUD and publication.
 *
 * Acceptance criterion 2: an admin publishes a lesson and it becomes visible
 * to students. `status()` is that act, and LessonObserver clears the
 * `lesson:{slug}` cache on save so the change is visible immediately rather
 * than after the hour's TTL (docs/architecture.md §11).
 */
final class LessonAdminController extends Controller
{
    public function __construct(
        private readonly LessonService $lessons,
        private readonly AdminLookupService $lookups,
        private readonly ContentTranslationService $translations,
    ) {}

    public function index(): Response
    {
        Gate::authorize('viewAny', Lesson::class);

        return Inertia::render('Admin/Lessons/Index', [
            'lessons' => AdminLessonResource::collection($this->lessons->paginateAll()),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Lesson::class);

        return Inertia::render('Admin/Lessons/Edit', [
            'lesson' => null,
            'options' => $this->formOptions(),
            'translations' => $this->translations->editorPayloads(Lesson::class, null),
        ]);
    }

    public function store(StoreLessonRequest $request): RedirectResponse
    {
        $lesson = $this->lessons->create($request->safe()->except('translations'));
        $this->translations->saveAll($lesson, TranslationRules::values($request));

        return redirect()
            ->route('admin.lessons.edit', $lesson)
            ->with('success', __('admin.flash.lesson.created', ['name' => $lesson->translated('title')]));
    }

    public function edit(Lesson $lesson): Response
    {
        Gate::authorize('update', $lesson);

        return Inertia::render('Admin/Lessons/Edit', [
            // resolve(): unwrapped, the shape the editor reads (see QuestionAdminController::edit).
            'lesson' => (new AdminLessonResource($lesson->loadMissing('organ')))->resolve(),
            'options' => $this->formOptions(),
            'translations' => $this->translations->editorPayloads(Lesson::class, $lesson),
        ]);
    }

    public function update(UpdateLessonRequest $request, Lesson $lesson): RedirectResponse
    {
        $this->lessons->update($lesson, $request->safe()->except('translations'));
        $this->translations->saveAll($lesson, TranslationRules::values($request));

        return back()->with('success', __('admin.flash.saved'));
    }

    public function status(Request $request, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('publish', $lesson);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(LessonStatus::class)],
        ]);

        $status = LessonStatus::from($validated['status']);

        $this->lessons->setStatus($lesson, $status);

        // A published lesson on a draft organ is still hidden — listPublished()
        // requires both. Saying so here saves an admin wondering why the lesson
        // they just published is not in the library.
        $organIsDraft = $status === LessonStatus::Published
            && $lesson->loadMissing('organ')->organ->status !== OrganStatus::Published;

        return back()->with('success', __(match (true) {
            $organIsDraft => 'admin.flash.lesson.published_organ_draft',
            $status === LessonStatus::Published => 'admin.flash.lesson.published',
            default => 'admin.flash.lesson.unpublished',
        }, ['name' => $lesson->translated('title')]));
    }

    public function destroy(Lesson $lesson): RedirectResponse
    {
        Gate::authorize('delete', $lesson);

        $name = $lesson->translated('title');

        $this->lessons->delete($lesson);

        return redirect()
            ->route('admin.lessons.index')
            ->with('success', __('admin.flash.lesson.deleted', ['name' => $name]));
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'organs' => $this->lookups->organOptions(App::getLocale()),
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
