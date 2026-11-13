<?php

declare(strict_types=1);

namespace App\Http\Requests\Search;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The one thing a search request may say: what the student typed.
 *
 * `q` is optional rather than required. The palette opens with an empty field
 * and a 422 on every keystroke that clears it would be noise; an empty query
 * is answered with an empty list instead (SearchService::search()).
 */
final class SearchRequest extends FormRequest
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
            'q' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function term(): string
    {
        $term = $this->validated('q');

        return is_string($term) ? trim($term) : '';
    }
}
