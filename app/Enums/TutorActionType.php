<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The closed vocabulary of 3D actions a tutor reply may request (handover 21).
 *
 * The tutor never drives Three.js. It asks for one of these, the server
 * validates the request (TutorActionValidator), and the browser re-validates
 * it before ViewerCommandRunner turns it into a viewer call. Anything not
 * named here is dropped, never approximated. Mirrors `ViewerAction['type']`
 * in resources/js/anatomy/types.ts.
 */
enum TutorActionType: string
{
    case Focus = 'focus';
    case Highlight = 'highlight';
    case Isolate = 'isolate';
    case Clear = 'clear';
    case Camera = 'camera';
    case Rotate = 'rotate';
    case Layer = 'layer';
    case Visibility = 'visibility';
    case Animate = 'animate';
    case Trace = 'trace';
    case Compare = 'compare';
    case Relate = 'relate';
    case Simulate = 'simulate';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
