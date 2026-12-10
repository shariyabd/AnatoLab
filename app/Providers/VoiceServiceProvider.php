<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\SpeechToTextInterface;
use App\Contracts\TextToSpeechInterface;
use App\Infrastructure\Voice\NullSpeechToText;
use App\Infrastructure\Voice\NullTextToSpeech;
use App\Services\Voice\VoiceProviderName;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use InvalidArgumentException;

/**
 * Handover 23: the voice tutor.
 *
 * Binds the speech contracts from `config/voice.php`. `browser` and `null`
 * both bind the null adapters — in browser mode the endpoints never reach
 * them (409 `useBrowser`), and in null mode they answer offline. Any other
 * value must name an adapter under `voice.adapters`; an unknown one fails
 * loudly at resolve time rather than quietly hearing nothing.
 *
 * Also registers the `voice` rate limiter and shares `voiceProvider` with
 * every Inertia page, so the client picks browser or server speech without
 * HandleInertiaRequests changing.
 */
final class VoiceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SpeechToTextInterface::class, fn (): SpeechToTextInterface => $this->makeAdapter(
            direction: 'stt',
            contract: SpeechToTextInterface::class,
            fallback: NullSpeechToText::class,
        ));

        $this->app->bind(TextToSpeechInterface::class, fn (): TextToSpeechInterface => $this->makeAdapter(
            direction: 'tts',
            contract: TextToSpeechInterface::class,
            fallback: NullTextToSpeech::class,
        ));
    }

    public function boot(): void
    {
        RateLimiter::for('voice', static fn (Request $request): Limit => Limit::perMinute(
            (int) config('voice.rate_limit_per_minute', 20)
        )->by('voice:'.($request->user()?->getAuthIdentifier() ?? $request->ip() ?? 'unknown')));

        Inertia::share('voiceProvider', static fn (): string => VoiceProviderName::current());
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $contract
     * @param  class-string<T>  $fallback
     * @return T
     */
    private function makeAdapter(string $direction, string $contract, string $fallback): object
    {
        $name = VoiceProviderName::current();

        if ($name === VoiceProviderName::BROWSER || $name === VoiceProviderName::NULL) {
            return $this->app->make($fallback);
        }

        $adapters = config('voice.adapters', []);

        if (! is_array($adapters) || ! array_key_exists($name, $adapters) || ! is_array($adapters[$name])) {
            throw new InvalidArgumentException(sprintf(
                'Unknown voice provider [%s]. Set VOICE_PROVIDER to browser, null, or a key of voice.adapters.',
                $name,
            ));
        }

        $class = $adapters[$name][$direction] ?? null;

        if ($class === null) {
            return $this->app->make($fallback);
        }

        $adapter = is_string($class) ? $this->app->make($class) : null;

        if (! $adapter instanceof $contract) {
            throw new InvalidArgumentException(sprintf(
                'Voice adapter [%s.%s] must implement %s.',
                $name,
                $direction,
                $contract,
            ));
        }

        return $adapter;
    }
}
