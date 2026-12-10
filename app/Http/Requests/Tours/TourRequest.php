<?php

declare(strict_types=1);

namespace App\Http\Requests\Tours;

use App\Models\Tour;
use App\Models\User;
use App\Services\Tours\TourService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Base for every tour request (handover 31): typed access to the student
 * and to the published tour named by the `{slug}` path segment.
 *
 * Used as-is by the endpoints that take nothing but the slug. Progress is
 * per student and checked in the services, so authorize() has nothing to
 * decide.
 */
class TourRequest extends FormRequest
{
    private ?Tour $resolvedTour = null;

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
    public function learner(): User
    {
        $user = $this->user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        return $user;
    }

    /**
     * The published tour in the path; 404 for an unknown or unpublished one.
     */
    public function tour(): Tour
    {
        if ($this->resolvedTour !== null) {
            return $this->resolvedTour;
        }

        $slug = $this->route('slug');
        $tour = is_string($slug) ? app(TourService::class)->find($slug) : null;

        return $this->resolvedTour = $tour ?? throw new NotFoundHttpException('No published tour matches that slug.');
    }
}
