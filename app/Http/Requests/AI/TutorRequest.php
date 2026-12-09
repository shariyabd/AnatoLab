<?php

declare(strict_types=1);

namespace App\Http\Requests\AI;

use App\Enums\LessonStatus;
use App\Enums\TutorIntent;
use App\Enums\TutorTask;
use App\Models\Lesson;
use App\Models\User;
use App\Services\AI\Actions\TutorActionValidator;
use App\Services\AI\TutorRequestData;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared validation for the three tutor endpoints.
 *
 * The subclasses differ only in whether a question is required, so the rules
 * that describe *what the student is looking at* live here once. Every one of
 * them ends at toData(): a controller never sees `$request->all()`, and the
 * service never sees a Request (invariant 7).
 *
 * Note what is not validated here, because it is not accepted at all: education
 * level, lesson title, and organ name are resolved server-side. A field the
 * client can set is a field that ends up in a prompt.
 */
abstract class TutorRequest extends FormRequest
{
    /**
     * Authorization is the `auth` middleware plus per-record scoping in
     * AITutorService: a conversationId naming someone else's thread starts a
     * new one rather than appending to it (docs/architecture.md §14). There is
     * no existing record to authorize against at this point, so there is
     * nothing here for a policy to decide.
     */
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
            // Slug rather than id, matching how Handover 03's read API resolves
            // an organ (routes/features/anatomy.php).
            'organSlug' => ['nullable', 'string', 'max:120'],
            'structureId' => ['nullable', 'integer', 'min:1'],
            'conversationId' => ['nullable', 'integer', 'min:1'],
            // Handover 22: Point-and-Ask. The intent and the view are closed
            // vocabularies; the lesson is a slug, and only its title — read
            // from the database — ever reaches a prompt.
            'intent' => ['nullable', 'string', Rule::enum(TutorIntent::class)],
            'lesson_slug' => ['nullable', 'string', 'max:120', $this->publishedLesson(...)],
            'view' => ['nullable', 'array:nearest_preset,isolated,layer,cross_section'],
            'view.nearest_preset' => ['nullable', 'string', Rule::in(TutorActionValidator::CAMERA_PRESETS)],
            'view.isolated' => ['required_with:view', 'boolean'],
            'view.layer' => ['required_with:view', 'string', Rule::in(TutorActionValidator::LAYERS)],
            'view.cross_section' => ['required_with:view', 'boolean'],
        ];
    }

    /**
     * A published lesson this student may read: a public one, or one of a
     * class they belong to.
     */
    private function publishedLesson(string $attribute, mixed $value, Closure $fail): void
    {
        $user = $this->user();

        if (! is_string($value) || ! $user instanceof User) {
            $fail(__('validation.exists', ['attribute' => 'lesson']));

            return;
        }

        $exists = Lesson::query()
            ->where('slug', $value)
            ->where('status', LessonStatus::Published)
            ->visibleTo($user)
            ->exists();

        if (! $exists) {
            $fail(__('validation.exists', ['attribute' => 'lesson']));
        }
    }

    abstract protected function task(): TutorTask;

    public function toData(): TutorRequestData
    {
        return TutorRequestData::fromValidated($this->task(), $this->validated());
    }

    /**
     * The authenticated student, typed.
     *
     * The `auth` middleware guarantees one; this converts that guarantee into
     * something the service's signature can rely on instead of a nullable
     * Authenticatable.
     *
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

    /**
     * The ceiling on a student question.
     *
     * Long enough for a real one, short enough that the prompt cannot be
     * stuffed with pasted text — the request body is the one part of the prompt
     * a student controls.
     */
    protected const MAX_QUESTION_LENGTH = 500;
}
