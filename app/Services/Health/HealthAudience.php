<?php

declare(strict_types=1);

namespace App\Services\Health;

use App\Enums\EducationLevel;
use App\Enums\HealthAgeBand;
use App\Models\User;

/**
 * Who health content is being chosen for (handover 36).
 *
 * Passed into HealthContentService instead of the service looking up the
 * signed-in user (invariant 1). `region` is ISO 3166-1 alpha-2, upper case, or
 * null when unknown — and an unknown region sees only content for everywhere.
 */
final readonly class HealthAudience
{
    public ?string $region;

    public function __construct(
        public HealthAgeBand $band,
        ?string $region,
        public string $locale,
    ) {
        $this->region = self::normaliseRegion($region);
    }

    /**
     * The default mapping from a learner's education level. Handover 38
     * refines it through LearningModeResolver (explorer → under 13); this
     * factory stays the fallback.
     */
    public static function fromUser(User $u, string $locale): self
    {
        $band = match ($u->education_level) {
            EducationLevel::MiddleSchool => HealthAgeBand::Under13,
            EducationLevel::HighSchool => HealthAgeBand::Teen,
            EducationLevel::Advanced => HealthAgeBand::Adult,
        };

        return new self($band, $u->region, $locale);
    }

    public static function normaliseRegion(?string $region): ?string
    {
        $trimmed = strtoupper(trim((string) $region));

        return $trimmed === '' ? null : $trimmed;
    }
}
