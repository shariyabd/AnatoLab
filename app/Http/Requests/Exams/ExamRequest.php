<?php

declare(strict_types=1);

namespace App\Http\Requests\Exams;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for every assessment-session request: typed access to the student.
 *
 * Also used as-is by the read-only endpoints, which take nothing from the
 * client but a session id in the path. Ownership is enforced in
 * AssessmentSessionService (another student's session is a 404), so there is
 * nothing for authorize() to decide here.
 */
class ExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @throws AuthenticationException
     */
    public function student(): User
    {
        $user = $this->user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        return $user;
    }
}
