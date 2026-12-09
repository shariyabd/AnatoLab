<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Health;

use App\Http\Requests\Admin\AdminRequest;
use App\Models\RedFlag;
use Illuminate\Validation\Rule;

/**
 * Edit a red flag's content. Approval has its own route.
 */
final class UpdateRedFlagRequest extends AdminRequest
{
    public const BN_FIELDS = ['label', 'description', 'action_text'];

    public function authorize(): bool
    {
        $flag = $this->route('redFlag');

        return $flag instanceof RedFlag && ($this->user()?->can('update', $flag) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'action_text' => ['required', 'string', 'max:5000'],
            'body_system_id' => ['nullable', 'integer', Rule::exists('body_systems', 'id')],
            'health_source_id' => ['required', 'integer', Rule::exists('health_sources', 'id')],
            'bn' => ['sometimes', 'array:'.implode(',', self::BN_FIELDS)],
            'bn.label' => ['nullable', 'string', 'max:255'],
            'bn.description' => ['nullable', 'string', 'max:5000'],
            'bn.action_text' => ['nullable', 'string', 'max:5000'],
            ...RegionRules::rules(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function flagAttributes(): array
    {
        $system = $this->validated('body_system_id');

        return [
            'label' => $this->validated('label'),
            'description' => $this->validated('description'),
            'action_text' => $this->validated('action_text'),
            'body_system_id' => $system === null ? null : (int) $system,
            'health_source_id' => (int) $this->validated('health_source_id'),
            'regions' => RegionRules::normalise($this->validated('regions')),
        ];
    }

    /**
     * Bangla values sent by the form; a field not sent is left alone.
     *
     * @return array<string, string|null>
     */
    public function translationsBn(): array
    {
        $sent = $this->validated('bn');

        if (! is_array($sent)) {
            return [];
        }

        $values = [];

        foreach (self::BN_FIELDS as $field) {
            if (array_key_exists($field, $sent)) {
                $values[$field] = is_string($sent[$field]) ? $sent[$field] : '';
            }
        }

        return $values;
    }
}
