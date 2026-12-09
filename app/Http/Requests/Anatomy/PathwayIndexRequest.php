<?php

declare(strict_types=1);

namespace App\Http\Requests\Anatomy;

use Illuminate\Foundation\Http\FormRequest;

/**
 * `?organ=<slug>` narrows the pathway list to pathways visiting that organ.
 */
final class PathwayIndexRequest extends FormRequest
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
            'organ' => ['sometimes', 'nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/'],
        ];
    }

    public function organSlug(): ?string
    {
        $organ = $this->validated('organ');

        return is_string($organ) && $organ !== '' ? $organ : null;
    }
}
