<?php

declare(strict_types=1);

namespace App\Http\Requests\AI;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/assessments/{id}/debrief (handover 18 C3).
 *
 * The body is `{}`: the debrief is built from the stored result only.
 * Ownership is the service's call — another student's session is a 404.
 */
final class DebriefRequest extends FormRequest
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
