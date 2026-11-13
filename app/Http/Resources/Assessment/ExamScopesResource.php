<?php

declare(strict_types=1);

namespace App\Http\Resources\Assessment;

use App\Http\Resources\Anatomy\OrganSummaryResource;
use App\Http\Resources\Concerns\TranslatesContent;
use App\Services\Assessment\ExamScopes;
use App\Services\Assessment\QuizSummary;
use App\Services\Assessment\SystemScope;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What the exam builder on Exams/Index can offer.
 *
 * `thumbnailUrl` resolves through OrganSummaryResource so there is one rule for
 * it in the whole application.
 *
 * @property-read ExamScopes $resource
 */
final class ExamScopesResource extends JsonResource
{
    use TranslatesContent;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        return [
            'organs' => $this->resource->organs->map(static fn (QuizSummary $summary): array => [
                'slug' => $summary->organ->slug,
                'name' => $summary->organ->translated('name'),
                'system' => [
                    'slug' => $summary->organ->bodySystem->slug,
                    'name' => $summary->organ->bodySystem->translated('name'),
                ],
                'questionCount' => $summary->questionCount,
                'thumbnailUrl' => OrganSummaryResource::resolveThumbnailUrl($summary->organ->thumbnail_path),
                'accentColor' => $summary->organ->accent_color,
            ])->values()->all(),
            'systems' => array_map(static fn (SystemScope $system): array => [
                'slug' => $system->slug,
                'name' => $system->name,
                'organCount' => $system->organCount,
                'questionCount' => $system->questionCount,
            ], $this->resource->systems),
        ];
    }
}
