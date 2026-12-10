<?php

declare(strict_types=1);

namespace App\Services\Demo\Offers;

/**
 * Something the tutor may offer to show (handover 30).
 *
 * Kind `demonstration` carries a pathwaySlug; kind `link` (handover 31's
 * tours) carries an href. An offer is only ever offered: nothing starts or
 * navigates until the student chooses it.
 */
final readonly class ShowMeOffer
{
    public const KIND_DEMONSTRATION = 'demonstration';

    public const KIND_LINK = 'link';

    /**
     * @param  string  $matchedBy  alias|keyword|ai|tour
     */
    public function __construct(
        public string $kind,
        public string $title,
        public ?string $pathwaySlug,
        public ?string $href,
        public string $matchedBy,
    ) {}
}
