<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teach;

use App\Http\Controllers\Controller;
use App\Http\Requests\Classroom\StoreClassroomRequest;
use App\Http\Requests\Classroom\UpdateClassroomRequest;
use App\Http\Resources\Classroom\ClassroomResource;
use App\Http\Resources\Classroom\RosterEntryResource;
use App\Models\Classroom;
use App\Models\User;
use App\Services\Classroom\ClassroomService;
use App\Services\Classroom\RosterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A teacher's classes: create, edit, archive, join code, roster (handover 44).
 *
 * Every action is authorized against ClassroomPolicy, not just the `teacher`
 * middleware, so a teacher cannot reach another teacher's class by URL.
 */
final class ClassroomController extends Controller
{
    public function __construct(
        private readonly ClassroomService $classrooms,
        private readonly RosterService $roster,
    ) {}

    public function create(): Response
    {
        Gate::authorize('create', Classroom::class);

        return Inertia::render('Teach/Classes/Create');
    }

    public function store(StoreClassroomRequest $request): RedirectResponse
    {
        $classroom = $this->classrooms->create($request->actor(), $request->classroomData());

        return redirect()
            ->route('teach.classes.show', $classroom)
            ->with('success', __('classroom.flash.created', ['name' => $classroom->name]));
    }

    public function show(Classroom $classroom): Response
    {
        Gate::authorize('view', $classroom);

        $classroom->load('teacher:id,name')->loadCount(['members', 'lessons']);

        return Inertia::render('Teach/Classes/Show', [
            'classroom' => (new ClassroomResource($classroom))->resolve(),
            'roster' => RosterEntryResource::collection($this->roster->roster($classroom))->resolve(),
            'can' => [
                'update' => Gate::allows('update', $classroom),
                'archive' => Gate::allows('archive', $classroom),
                'manageMembers' => Gate::allows('manageMembers', $classroom),
            ],
        ]);
    }

    public function update(UpdateClassroomRequest $request, Classroom $classroom): RedirectResponse
    {
        $this->classrooms->update($classroom, $request->classroomData());

        return back()->with('success', __('classroom.flash.saved'));
    }

    /**
     * Archive, not delete (handover 44, HTTP table: destroy = archive).
     */
    public function destroy(Classroom $classroom): RedirectResponse
    {
        Gate::authorize('archive', $classroom);

        $this->classrooms->archive($classroom);

        return redirect()
            ->route('teach.index')
            ->with('success', __('classroom.flash.archived', ['name' => $classroom->name]));
    }

    public function rotateJoinCode(Classroom $classroom): RedirectResponse
    {
        Gate::authorize('update', $classroom);

        $this->classrooms->rotateJoinCode($classroom);

        return back()->with('success', __('classroom.flash.code_rotated'));
    }

    public function destroyMember(Classroom $classroom, User $user): RedirectResponse
    {
        Gate::authorize('manageMembers', $classroom);

        if (! $this->classrooms->isMember($classroom, $user)) {
            throw new NotFoundHttpException('Not a member of this class.');
        }

        $this->classrooms->removeMember($classroom, $user);

        return back()->with('success', __('classroom.flash.member_removed', ['name' => $user->name]));
    }
}
