<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabel;

/**
 * What a group of health statements is about (handover 36).
 *
 * Case order is the order a health hub lists its sections in.
 */
enum HealthTopicType: string
{
    use TranslatesLabel;

    case Function = 'function';
    case HealthyHabits = 'healthy_habits';
    case Nutrition = 'nutrition';
    case RiskFactors = 'risk_factors';
    case Conditions = 'conditions';
    case Prevention = 'prevention';
    case WarningSigns = 'warning_signs';
    case ProfessionalCare = 'professional_care';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
