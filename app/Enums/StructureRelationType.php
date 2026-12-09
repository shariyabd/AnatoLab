<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabel;

/**
 * How one structure relates to another.
 *
 * A closed vocabulary rather than free text because the AI context builder
 * (Handover 08) renders these as prose — "the left ventricle ejects into the
 * aorta" — and a typo in a free-text column becomes a sentence a student reads.
 */
enum StructureRelationType: string
{
    use TranslatesLabel;

    /** Physically neighbouring, with no directional flow implied. */
    case Adjacent = 'adjacent';

    /** The subject is anatomically contained within the related structure. */
    case PartOf = 'part_of';

    /** Continuous with it — flow, air, or signal passes from subject to related. */
    case FlowsInto = 'flows_into';

    /** Paired across the midline, or the functional counterpart of the subject. */
    case Counterpart = 'counterpart';

    /*
    | Handover 20 (knowledge graph). Appended, never reordered: rows store the
    | value and the cases above keep their meaning.
    */

    /** Directly continuous with it — a vessel joining a chamber, a duct opening into an organ. */
    case ConnectsTo = 'connects_to';

    /** The subject (an artery) carries blood to the related structure. */
    case Supplies = 'supplies';

    /** The subject (a vein) carries blood away from the related structure. */
    case Drains = 'drains';

    /** The subject (a nerve) carries nerve fibres to the related structure. */
    case Innervates = 'innervates';

    /** The subject controls the related structure's activity, by hormone or nerve signal. */
    case Regulates = 'regulates';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
