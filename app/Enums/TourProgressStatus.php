<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A student's state in one tour (handover 31).
 */
enum TourProgressStatus: string
{
    case InProgress = 'in_progress';
    case Completed = 'completed';
}
