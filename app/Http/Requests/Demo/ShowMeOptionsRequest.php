<?php

declare(strict_types=1);

namespace App\Http\Requests\Demo;

/**
 * GET /api/v1/show-me/options?organ=&structure= (handover 30).
 */
final class ShowMeOptionsRequest extends DemoRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'organ' => $this->organRules(),
            'structure' => $this->structureRules(),
        ];
    }

    protected function organField(): string
    {
        return 'organ';
    }

    protected function structureField(): string
    {
        return 'structure';
    }
}
