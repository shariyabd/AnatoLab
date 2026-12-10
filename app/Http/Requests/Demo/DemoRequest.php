<?php

declare(strict_types=1);

namespace App\Http\Requests\Demo;

use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Models\User;
use App\Services\Anatomy\AnatomyGraphService;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Shared by the show-me requests (handover 30): the learner, a published
 * organ by slug, and an optional published structure that must belong to it.
 * Controllers get typed models from here and never see `$request->all()`.
 */
abstract class DemoRequest extends FormRequest
{
    private ?Organ $resolvedOrgan = null;

    public function authorize(): bool
    {
        return true;
    }

    /** The organ field's name in this request's input. */
    abstract protected function organField(): string;

    /** The structure field's name in this request's input. */
    abstract protected function structureField(): string;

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

    public function organ(): Organ
    {
        return $this->publishedOrgan($this->validated($this->organField()))
            ?? throw new NotFoundHttpException('No published organ matches that slug.');
    }

    public function structure(): ?AnatomicalStructure
    {
        $id = $this->validated($this->structureField());

        return $id === null ? null : $this->graph()->findPublishedStructure((int) $id);
    }

    /**
     * @return list<mixed>
     */
    protected function organRules(): array
    {
        return ['required', 'string', 'max:120', $this->mustBePublishedOrgan(...)];
    }

    /**
     * @return list<mixed>
     */
    protected function structureRules(): array
    {
        return ['nullable', 'integer', 'min:1', $this->mustBeOnOrgan(...)];
    }

    private function mustBePublishedOrgan(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->publishedOrgan($value) === null) {
            $fail(__('validation.exists', ['attribute' => 'organ']));
        }
    }

    private function mustBeOnOrgan(string $attribute, mixed $value, Closure $fail): void
    {
        $organ = $this->publishedOrgan($this->input($this->organField()));
        $structure = is_numeric($value) ? $this->graph()->findPublishedStructure((int) $value) : null;

        if ($organ === null || $structure === null || (int) $structure->organ_id !== (int) $organ->getKey()) {
            $fail(__('validation.exists', ['attribute' => 'structure']));
        }
    }

    private function publishedOrgan(mixed $slug): ?Organ
    {
        if (! is_string($slug) || $slug === '') {
            return null;
        }

        if ($this->resolvedOrgan?->slug === $slug) {
            return $this->resolvedOrgan;
        }

        return $this->resolvedOrgan = $this->graph()->findPublishedOrgan($slug);
    }

    private function graph(): AnatomyGraphService
    {
        return app(AnatomyGraphService::class);
    }
}
