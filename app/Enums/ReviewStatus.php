<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabel;

/**
 * Where a piece of health content is in human review (handover 36).
 *
 * Only `approved` content reaches a learner (docs/handovers/final-prd-program.md
 * §2 rule 8). `unreviewed` exists only for legacy `organ_conditions` rows that
 * predate the review workflow; new health content starts as `draft`.
 *
 * Moving between states is HealthReviewService's job; this enum only says
 * which moves exist.
 */
enum ReviewStatus: string
{
    use TranslatesLabel;

    case Unreviewed = 'unreviewed';
    case Draft = 'draft';
    case InReview = 'in_review';
    case Approved = 'approved';
    case Retired = 'retired';

    /**
     * The states a learner may be shown when `health.show_unreviewed` is on
     * (never in production). Always flagged with their status.
     *
     * @return list<self>
     */
    public static function previewable(): array
    {
        return [self::Draft, self::InReview];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
