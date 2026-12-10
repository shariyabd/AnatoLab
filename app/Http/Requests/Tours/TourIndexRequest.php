<?php

declare(strict_types=1);

namespace App\Http\Requests\Tours;

use App\Models\Organ;
use App\Services\Anatomy\AnatomyGraphService;

/**
 * `GET /api/v1/tours?organ=` (handover 31). An organ that is unknown or
 * unpublished matches no tour; it is not a validation error.
 */
final class TourIndexRequest extends TourRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['organ' => ['nullable', 'string', 'max:120']];
    }

    public function organSlug(): ?string
    {
        $slug = $this->validated('organ');

        return is_string($slug) && $slug !== '' ? $slug : null;
    }

    public function organ(): ?Organ
    {
        $slug = $this->organSlug();

        return $slug === null ? null : app(AnatomyGraphService::class)->findPublishedOrgan($slug);
    }
}
