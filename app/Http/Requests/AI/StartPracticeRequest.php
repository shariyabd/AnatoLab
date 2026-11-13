<?php

declare(strict_types=1);

namespace App\Http\Requests\AI;

use App\Enums\OrganStatus;
use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Models\User;
use App\Services\AI\Phrasebook;
use App\Services\AI\Practice\PracticeRequestData;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * POST /api/v1/ai/practice (handover 18 C3).
 *
 * `{organ_slug, structure_id?, count?}` — the organ must be published, and a
 * structure, when given, must be a published structure of that organ. The
 * paper itself is chosen server-side; nothing here can name a question.
 */
final class StartPracticeRequest extends FormRequest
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
            'organ_slug' => [
                'required',
                'string',
                'max:120',
                Rule::exists('organs', 'slug')->where('status', OrganStatus::Published->value),
            ],
            'structure_id' => ['nullable', 'integer', 'min:1'],
            'count' => [
                'nullable',
                'integer',
                'min:'.PracticeRequestData::MIN_COUNT,
                'max:'.PracticeRequestData::MAX_COUNT,
            ],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->input('structure_id') === null) {
                    return;
                }

                $belongs = AnatomicalStructure::query()
                    ->whereKey((int) $this->input('structure_id'))
                    ->where('is_published', true)
                    ->whereHas('organ', fn ($organ) => $organ->where('slug', (string) $this->input('organ_slug')))
                    ->exists();

                if (! $belongs) {
                    $validator->errors()->add('structure_id', Phrasebook::text('practice.structure_mismatch', App::getLocale()));
                }
            },
        ];
    }

    public function toData(): PracticeRequestData
    {
        /** @var array{organ_slug: string, structure_id?: int|string|null, count?: int|string|null} $validated */
        $validated = $this->validated();

        return new PracticeRequestData(
            organSlug: $validated['organ_slug'],
            structureId: isset($validated['structure_id']) ? (int) $validated['structure_id'] : null,
            count: isset($validated['count']) ? (int) $validated['count'] : PracticeRequestData::DEFAULT_COUNT,
        );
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
