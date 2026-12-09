<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Classroom\ListTeacherAccountsRequest;
use App\Http\Requests\Classroom\UpdateUserRoleRequest;
use App\Http\Resources\Classroom\TeacherAccountResource;
use App\Models\User;
use App\Services\Classroom\TeacherRoleService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Promote an account to teacher, or demote it back (handover 44).
 *
 * Admin-only twice over: the `admin` middleware on the route group, and the
 * `manage-teacher-role` gate in each FormRequest.
 */
final class TeacherRoleAdminController extends Controller
{
    public function __construct(private readonly TeacherRoleService $roles) {}

    public function index(ListTeacherAccountsRequest $request): Response
    {
        $search = $request->search();

        return Inertia::render('Admin/Teachers/Index', [
            'accounts' => TeacherAccountResource::collection($this->roles->paginateAccounts($search)),
            'teachers' => $this->roles->teacherOptions(),
            'filters' => ['search' => $search],
        ]);
    }

    public function update(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        $role = $request->role();

        $this->roles->changeRole(account: $user, role: $role, reassignTo: $request->reassignTo());

        return back()->with('success', __(
            $role === UserRole::Teacher ? 'classroom.flash.promoted' : 'classroom.flash.demoted',
            ['name' => $user->name],
        ));
    }
}
