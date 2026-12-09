<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabel;

/**
 * What kind of publisher a health source is (handover 36).
 */
enum HealthSourceType: string
{
    use TranslatesLabel;

    case Government = 'government';
    case PublicHealthOrg = 'public_health_org';
    case MedicalInstitution = 'medical_institution';
    case PeerReviewed = 'peer_reviewed';
    case ClinicalGuideline = 'clinical_guideline';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
