<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Health;

use App\Enums\HealthAgeBand;
use App\Enums\NutritionRole;
use App\Http\Requests\Admin\AdminRequest;
use App\Models\HealthStatement;
use Illuminate\Validation\Rule;

/**
 * Edit a statement's content. Review fields are not accepted here: they change
 * only through the review routes.
 */
final class UpdateHealthStatementRequest extends AdminRequest
{
    public function authorize(): bool
    {
        $statement = $this->route('statement');

        return $statement instanceof HealthStatement && ($this->user()?->can('update', $statement) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:5000'],
            'body_bn' => ['nullable', 'string', 'max:5000'],
            'age_band' => ['required', Rule::enum(HealthAgeBand::class)],
            'nutrition_role' => ['nullable', Rule::enum(NutritionRole::class)],
            'health_source_id' => ['required', 'integer', Rule::exists('health_sources', 'id')],
            'evidence_reference' => ['required', 'string', 'max:255'],
            ...RegionRules::rules(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function statementAttributes(): array
    {
        return [
            'body' => $this->validated('body'),
            'age_band' => $this->validated('age_band'),
            'nutrition_role' => $this->validated('nutrition_role'),
            'health_source_id' => (int) $this->validated('health_source_id'),
            'evidence_reference' => $this->validated('evidence_reference'),
            'regions' => RegionRules::normalise($this->validated('regions')),
        ];
    }

    /**
     * The Bangla body, or null when the form did not send one.
     */
    public function bodyBn(): ?string
    {
        if (! $this->has('body_bn')) {
            return null;
        }

        $value = $this->validated('body_bn');

        return is_string($value) ? $value : '';
    }
}
