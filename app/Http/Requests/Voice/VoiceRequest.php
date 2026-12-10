<?php

declare(strict_types=1);

namespace App\Http\Requests\Voice;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared by the voice endpoints (handover 23): the authenticated learner.
 */
abstract class VoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @throws AuthenticationException
     */
    public function learner(): User
    {
        $user = $this->user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        return $user;
    }
}
