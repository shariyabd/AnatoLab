<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Classroom\JoinClassroomRequest;
use App\Http\Resources\Classroom\StudentClassroomResource;
use App\Models\Classroom;
use App\Models\User;
use App\Services\Classroom\AlreadyMember;
use App\Services\Classroom\ClassroomFull;
use App\Services\Classroom\ClassroomService;
use App\Services\Classroom\InvalidJoinCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A student's side of classes: join by code, see their classes, leave one
 * (handover 44).
 *
 * The code itself is never logged, flashed back, or recorded as a learning
 * event. A failed join says the same thing whether the code is unknown, the
 * class archived, or joining switched off, so it leaks no class name.
 */
final class ClassJoinController extends Controller
{
    public function __construct(private readonly ClassroomService $classrooms) {}

    public function create(Request $request): Response
    {
        /** @var User $student */
        $student = $request->user();

        return Inertia::render('Classes/Join', [
            'classes' => StudentClassroomResource::collection($this->classrooms->classesForStudent($student))->resolve(),
        ]);
    }

    public function store(JoinClassroomRequest $request): RedirectResponse
    {
        try {
            $classroom = $this->classrooms->join($request->actor(), $request->code());
        } catch (InvalidJoinCode) {
            throw ValidationException::withMessages(['code' => __('classroom.join.invalid')]);
        } catch (ClassroomFull) {
            throw ValidationException::withMessages(['code' => __('classroom.join.full')]);
        } catch (AlreadyMember) {
            throw ValidationException::withMessages(['code' => __('classroom.join.already_member')]);
        }

        return redirect()
            ->route('classes.join')
            ->with('success', __('classroom.flash.joined', ['name' => $classroom->name]));
    }

    public function destroy(Request $request, Classroom $classroom): RedirectResponse
    {
        /** @var User $student */
        $student = $request->user();

        if (! $this->classrooms->isMember($classroom, $student)) {
            throw new NotFoundHttpException('Not a member of this class.');
        }

        $this->classrooms->leave($student, $classroom);

        return redirect()
            ->route('classes.join')
            ->with('success', __('classroom.flash.left', ['name' => $classroom->name]));
    }

    /**
     * `GET /api/v1/classes`: the student's classes, `[{id, name, teacherName}]`.
     *
     * @return AnonymousResourceCollection<int, StudentClassroomResource>
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $student */
        $student = $request->user();

        return StudentClassroomResource::collection($this->classrooms->classesForStudent($student, withLessons: false));
    }
}
