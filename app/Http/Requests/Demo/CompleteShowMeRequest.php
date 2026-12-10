<?php

declare(strict_types=1);

namespace App\Http\Requests\Demo;

use App\Models\AnatomyPathway;
use App\Models\User;
use App\Services\Demo\DemonstrationScriptBuilder;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/show-me/complete (handover 30): a demonstration of a published
 * pathway reached its end. `demonstration_completed` is not client-reportable,
 * so the server records it from here.
 */
final class CompleteShowMeRequest extends FormRequest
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
        return [
            'pathway_slug' => ['required', 'string', 'max:100', $this->mustBePublishedPathway(...)],
            'steps_seen' => ['required', 'integer', 'min:1', 'max:'.DemonstrationScriptBuilder::MAX_STEPS],
        ];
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

    public function pathwaySlug(): string
    {
        return (string) $this->validated('pathway_slug');
    }

    public function stepsSeen(): int
    {
        return (int) $this->validated('steps_seen');
    }

    private function mustBePublishedPathway(string $attribute, mixed $value, Closure $fail): void
    {
        $exists = is_string($value) && AnatomyPathway::query()->published()->where('slug', $value)->exists();

        if (! $exists) {
            $fail(__('validation.exists', ['attribute' => 'pathway']));
        }
    }
}
