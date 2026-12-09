<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for the /teach area (handover 44). Admins pass every teacher gate.
 *
 * A coarse gate only: every class and every class lesson is still authorized
 * against ClassroomPolicy / TeacherLessonPolicy, so a teacher who passes here
 * still cannot reach another teacher's class.
 *
 * 403 rather than EnsureUserIsAdmin's 404: the teacher area is advertised in
 * the product, so its existence is not a secret worth hiding.
 */
final class EnsureUserIsTeacher
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! ($user->isTeacher() || $user->isAdmin())) {
            abort(403);
        }

        return $next($request);
    }
}
