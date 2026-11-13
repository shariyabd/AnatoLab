<?php

declare(strict_types=1);

namespace App\Http\Requests\I18n;

use App\Support\I18n\Locale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** `POST /locale {locale}` — open to guests and students alike. */
final class UpdateLocaleRequest extends FormRequest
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
            'locale' => ['required', 'string', Rule::enum(Locale::class)],
        ];
    }

    public function locale(): Locale
    {
        return Locale::from((string) $this->validated('locale'));
    }
}
