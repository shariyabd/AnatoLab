<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * One step of a "Show me" demonstration (handover 30).
 *
 * `explain` is narration only; `action` narrates while it runs validated
 * viewer actions; `pause` and `predict` wait for the student to continue.
 * Without handover 28, `predict` plays exactly like `pause`.
 */
enum DemonstrationStepKind: string
{
    case Explain = 'explain';
    case Action = 'action';
    case Predict = 'predict';
    case Pause = 'pause';
}
