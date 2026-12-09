<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teach;

use App\Http\Controllers\Controller;
use App\Http\Resources\Classroom\ClassroomResource;
use App\Models\Classroom;
use App\Models\User;
use App\Services\Classroom\ClassroomService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The teacher's home: one card per class (handover 44).
 */
final class TeachController extends Controller
{
    public function __construct(private readonly ClassroomService $classrooms) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Classroom::class);

        /** @var User $teacher */
        $teacher = $request->user();

        return Inertia::render('Teach/Index', [
            'classes' => ClassroomResource::collection($this->classrooms->classesFor($teacher))->resolve(),
            'canCreate' => Gate::allows('create', Classroom::class),
            'canManageTeachers' => Gate::allows('manage-teacher-role'),
        ]);
    }
}
