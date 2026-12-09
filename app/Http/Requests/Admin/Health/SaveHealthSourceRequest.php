<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Health;

use App\Enums\HealthSourceType;
use App\Http\Requests\Admin\AdminRequest;
use App\Models\HealthSource;
use Illuminate\Validation\Rule;

/**
 * Create or update an entry in the source register.
 */
final class SaveHealthSourceRequest extends AdminRequest
{
    public function authorize(): bool
    {
        $source = $this->route('source');

        return $source instanceof HealthSource
            ? ($this->user()?->can('update', $source) ?? false)
            : ($this->user()?->can('create', HealthSource::class) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $source = $this->route('source');

        return [
            'slug' => [
                'required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('health_sources', 'slug')->ignore($source instanceof HealthSource ? $source->id : null),
            ],
            'title' => ['required', 'string', 'max:255'],
            'publisher' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url:https,http', 'max:2048'],
            'source_type' => ['required', Rule::enum(HealthSourceType::class)],
            'trust_tier' => ['required', 'integer', Rule::in(HealthSource::TRUST_TIERS)],
            'accessed_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'licence_note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
