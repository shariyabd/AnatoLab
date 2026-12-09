<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Health;

use App\Http\Requests\Admin\AdminRequest;
use App\Models\HealthStatement;

/**
 * Approve or reject a statement. Notes are required for both: an approval
 * records what the reviewer checked, a rejection what needs to change.
 */
final class ReviewHealthStatementRequest extends AdminRequest
{
    public function authorize(): bool
    {
        $statement = $this->route('statement');
        $ability = $this->routeIs('admin.health.statements.approve') ? 'approve' : 'reject';

        return $statement instanceof HealthStatement && ($this->user()?->can($ability, $statement) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'notes' => ['required', 'string', 'max:2000'],
        ];
    }

    public function notes(): string
    {
        return (string) $this->validated('notes');
    }
}
