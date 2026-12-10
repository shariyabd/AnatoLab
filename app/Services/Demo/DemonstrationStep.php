<?php

declare(strict_types=1);

namespace App\Services\Demo;

use App\Enums\DemonstrationStepKind;
use App\Services\AI\Actions\TutorAction;

/**
 * One step of a DemonstrationScript (handover 30).
 *
 * Actions are TutorActions, so holding one means TutorActionValidator has
 * already checked it against the organ on stage.
 */
final readonly class DemonstrationStep
{
    /**
     * @param  list<TutorAction>  $actions
     */
    public function __construct(
        public DemonstrationStepKind $kind,
        public ?string $text = null,
        public array $actions = [],
        public ?string $predictionSlug = null,
        public ?string $organSlug = null,
    ) {}
}
