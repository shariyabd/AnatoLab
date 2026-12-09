<?php

declare(strict_types=1);

namespace App\Http\Requests\Anatomy;

use Illuminate\Foundation\Http\FormRequest;

/**
 * `?depth=1|2` for a structure's neighbourhood graph. Defaults to 1.
 */
final class GraphRequest extends FormRequest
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
            'depth' => ['sometimes', 'integer', 'in:1,2'],
        ];
    }

    public function depth(): int
    {
        $depth = $this->validated('depth');

        return is_numeric($depth) ? (int) $depth : 1;
    }
}
