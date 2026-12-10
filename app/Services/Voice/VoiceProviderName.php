<?php

declare(strict_types=1);

namespace App\Services\Voice;

/**
 * The configured voice provider's name (handover 23), normalised.
 *
 * `VOICE_PROVIDER=null` in an env file reaches config() as PHP null, so a
 * null or empty value means the `null` provider — the same rule
 * RagServiceProvider applies to its own keys.
 */
final class VoiceProviderName
{
    public const BROWSER = 'browser';

    public const NULL = 'null';

    public static function current(): string
    {
        $value = config('voice.provider');

        return is_string($value) && $value !== '' ? $value : self::NULL;
    }

    /** Browser mode: the server takes no audio and makes none. */
    public static function usesBrowser(): bool
    {
        return self::current() === self::BROWSER;
    }
}
