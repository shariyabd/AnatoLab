<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabel;

/**
 * What the client-side proctor may report (handover 18, §2.6 and C2).
 *
 * Consent-based and observational: these are logged against the session and
 * shown on the result, never used to change a score.
 */
enum IntegrityEventType: string
{
    use TranslatesLabel;

    case TabHidden = 'tab_hidden';
    case WindowBlur = 'window_blur';
    case FullscreenExit = 'fullscreen_exit';
    case CopyAttempt = 'copy_attempt';
    case PasteAttempt = 'paste_attempt';
    case ContextMenu = 'context_menu';
    case CameraDenied = 'camera_denied';
    case CameraLost = 'camera_lost';
    case DevtoolsSuspected = 'devtools_suspected';

    /** Leaving the exam window, however it happened. */
    public function isFocusLoss(): bool
    {
        return $this === self::TabHidden || $this === self::WindowBlur;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
