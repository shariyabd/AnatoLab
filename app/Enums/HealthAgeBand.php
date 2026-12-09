<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabel;

/**
 * Who a health statement is written for (handover 36).
 *
 * `all` suits every audience. The other bands are exact: a statement written
 * for 18+ is never shown to a younger band, and a statement written for
 * under-13s is not shown to adults, who get their own wording.
 */
enum HealthAgeBand: string
{
    use TranslatesLabel;

    case All = 'all';
    case Under13 = 'under_13';
    case Teen = '13_18';
    case Adult = '18_plus';

    /**
     * The statement bands an audience in this band may see.
     *
     * @return list<self>
     */
    public function visibleBands(): array
    {
        return $this === self::All ? [self::All] : [self::All, $this];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
