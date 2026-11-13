<?php

declare(strict_types=1);

namespace App\Http\Requests\Flashcards;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The base for every flashcard request: authenticated, personal, bodiless.
 *
 * No route takes a user parameter, so there is no request shape that asks
 * about another student's deck; `student()` is the only identity the service
 * ever sees (invariant 1).
 */
class FlashcardRequest extends FormRequest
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
