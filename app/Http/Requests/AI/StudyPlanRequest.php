<?php

declare(strict_types=1);

namespace App\Http\Requests\AI;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/ai/study-plan (handover 18 C3).
 *
 * The body is `{}`: everything the plan is built from — mastery, attempts,
 * lessons — is read server-side for the authenticated student. Nothing a client
 * sends can steer which areas are called weak.
 */
final class StudyPlanRequest extends FormRequest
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
