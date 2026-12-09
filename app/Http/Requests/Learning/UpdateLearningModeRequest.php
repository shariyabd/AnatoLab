<?php

declare(strict_types=1);

namespace App\Http\Requests\Learning;

use App\Enums\LearningMode;
use App\Enums\NarratorPersona;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * `PUT /settings/learning` — handover 24.
 */
final class UpdateLearningModeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'learning_mode' => ['required', Rule::enum(LearningMode::class)],
            'narrator' => ['required', Rule::enum(NarratorPersona::class)],
        ];
    }

    public function mode(): LearningMode
    {
        return LearningMode::from($this->string('learning_mode')->toString());
    }

    public function narrator(): NarratorPersona
    {
        return NarratorPersona::from($this->string('narrator')->toString());
    }
}
