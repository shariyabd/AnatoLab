<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lessons\KnowledgeCheckRequest;
use App\Http\Requests\Lessons\LessonCompleteRequest;
use App\Http\Requests\Lessons\LessonIndexRequest;
use App\Http\Requests\Lessons\LessonProgressRequest;
use App\Http\Requests\Lessons\LessonShowRequest;
use App\Http\Resources\Lessons\KnowledgeCheckResultResource;
use App\Http\Resources\Lessons\LessonProgressResource;
use App\Http\Resources\Lessons\LessonResource;
use App\Http\Resources\Lessons\LessonSummaryResource;
use App\Models\Lesson;
use App\Models\User;
use App\Services\Classroom\TeacherLessonService;
use App\Services\Lessons\InvalidKnowledgeCheckOption;
use App\Services\Lessons\KnowledgeCheckUnavailable;
use App\Services\Lessons\LessonService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The lesson API (docs/architecture.md §7, docs/handovers/06-lessons.md).
 *
 * Thin by construction: validate through a FormRequest, delegate to
 * LessonService with the student as an argument, return a Resource
 * (invariant 7). Nothing here decides anything — including who a progress row
 * belongs to, which is settled by the service taking a User rather than
 * reading one out of the request.
 *
 * Route model binding is deliberately not used, for the same reason
 * Api\V1\AnatomyController avoids it: binding would query the row again and
 * step around the `lesson:{slug}` cache that pays for this endpoint
 * (docs/architecture.md §11).
 */
final class LessonController extends Controller
{
    public function __construct(
        private readonly LessonService $lessons,
        private readonly TeacherLessonService $classLessons,
    ) {}

    /**
     * @return AnonymousResourceCollection<int, LessonSummaryResource>
     */
    public function index(LessonIndexRequest $request): AnonymousResourceCollection
    {
        $student = $request->student();
        $lessons = $this->lessons->listPublished($request->filters(), App::getLocale());

        return LessonSummaryResource::forStudent(
            $lessons,
            $this->lessons->progressForLessons($student, $lessons),
        );
    }

    public function show(LessonShowRequest $request, string $lesson): LessonResource
    {
        $student = $request->student();
        $found = $this->resolve($lesson, $student);

        return new LessonResource(
            $found,
            $this->lessons->progressFor($student, $found),
            $this->lessons->checkpointsFor($found, App::getLocale()),
        );
    }

    /**
     * Grade one knowledge-check answer.
     *
     * The two service exceptions map onto the two ways a request can be wrong:
     * a step that is not a graded check is a 404 (the same answer an unknown
     * lesson gets), an option from another question is a 422 on `option`.
     */
    public function check(KnowledgeCheckRequest $request, string $lesson, string $step): KnowledgeCheckResultResource
    {
        $student = $request->student();

        try {
            $result = $this->lessons->checkKnowledge(
                $student,
                $this->resolve($lesson, $student),
                (int) $step,
                $request->optionId(),
                App::getLocale(),
            );
        } catch (KnowledgeCheckUnavailable) {
            throw new NotFoundHttpException('That step is not a graded knowledge check.');
        } catch (InvalidKnowledgeCheckOption $invalid) {
            throw ValidationException::withMessages(['option' => $invalid->getMessage()]);
        }

        return new KnowledgeCheckResultResource($result);
    }

    public function complete(LessonCompleteRequest $request, string $lesson): LessonProgressResource
    {
        $student = $request->student();

        return new LessonProgressResource(
            $this->lessons->complete($student, $this->resolve($lesson, $student)),
        );
    }

    public function progress(LessonProgressRequest $request, string $lesson): LessonProgressResource
    {
        $student = $request->student();

        return new LessonProgressResource(
            $this->lessons->recordStepProgress(
                user: $student,
                lesson: $this->resolve($lesson, $student),
                stepIndex: $request->stepIndex(),
            ),
        );
    }

    /**
     * An unknown slug and an unpublished lesson are the same 404: a draft
     * lesson's existence is not something a URL guess should confirm.
     */
    private function resolve(string $slug, User $reader): Lesson
    {
        $found = $this->lessons->findPublishedBySlug($slug, App::getLocale())
            ?? $this->classLessons->findPublishedForReader($reader, $slug, App::getLocale()); // Handover 44: class lessons, members only.

        if ($found === null) {
            throw new NotFoundHttpException('No published lesson matches that slug.');
        }

        return $found;
    }
}
