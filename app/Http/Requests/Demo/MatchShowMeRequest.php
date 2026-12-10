<?php

declare(strict_types=1);

namespace App\Http\Requests\Demo;

/**
 * POST /api/v1/show-me/match (handover 30): is there something to offer for
 * the student's free text on this organ?
 */
final class MatchShowMeRequest extends DemoRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'query' => ['required', 'string', 'max:'.ShowMeRequest::MAX_QUERY],
            'organ_slug' => $this->organRules(),
            'structure_id' => $this->structureRules(),
        ];
    }

    public function queryText(): string
    {
        return (string) $this->validated('query');
    }

    protected function organField(): string
    {
        return 'organ_slug';
    }

    protected function structureField(): string
    {
        return 'structure_id';
    }
}
