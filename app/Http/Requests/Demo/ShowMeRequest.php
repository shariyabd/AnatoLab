<?php

declare(strict_types=1);

namespace App\Http\Requests\Demo;

/**
 * POST /api/v1/show-me (handover 30): a demonstration for the organ on stage,
 * by pathway slug, by the student's words, or by a structure.
 */
final class ShowMeRequest extends DemoRequest
{
    public const MAX_QUERY = 500;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'organ_slug' => $this->organRules(),
            'pathway_slug' => ['nullable', 'required_without_all:query,structure_id', 'string', 'max:100', 'regex:/^[a-z0-9][a-z0-9-]*$/'],
            'query' => ['nullable', 'required_without_all:pathway_slug,structure_id', 'string', 'max:'.self::MAX_QUERY],
            'structure_id' => [...$this->structureRules(), 'required_without_all:pathway_slug,query'],
        ];
    }

    public function pathwaySlug(): ?string
    {
        $slug = $this->validated('pathway_slug');

        return is_string($slug) ? $slug : null;
    }

    public function queryText(): ?string
    {
        $query = $this->validated('query');

        return is_string($query) ? $query : null;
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
