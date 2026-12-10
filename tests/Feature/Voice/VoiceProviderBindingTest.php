<?php

declare(strict_types=1);

use App\Contracts\SpeechAudio;
use App\Contracts\SpeechToTextInterface;
use App\Contracts\TextToSpeechInterface;
use App\Contracts\Transcript;
use App\Contracts\VoiceSpec;
use App\Infrastructure\Voice\NullSpeechToText;
use App\Infrastructure\Voice\NullTextToSpeech;
use App\Models\User;

final class BindingTestRecogniser implements SpeechToTextInterface
{
    public function transcribe(string $audioPath, string $locale): Transcript
    {
        return new Transcript('heard', 0.9, false);
    }
}

final class BindingTestSynthesiser implements TextToSpeechInterface
{
    public function synthesize(string $text, string $locale, VoiceSpec $voice): SpeechAudio
    {
        return new SpeechAudio(null, 'audio/wav', false);
    }
}

it('binds the null adapters for the browser and null providers', function (?string $provider): void {
    config()->set('voice.provider', $provider);

    expect(app(SpeechToTextInterface::class))->toBeInstanceOf(NullSpeechToText::class)
        ->and(app(TextToSpeechInterface::class))->toBeInstanceOf(NullTextToSpeech::class);
})->with([
    'browser' => ['browser'],
    'null' => ['null'],
    'VOICE_PROVIDER=null read as PHP null' => [null],
]);

it('defaults to the browser provider', function (): void {
    expect(config('voice.provider'))->toBe('browser');
});

it('binds a configured adapter, falling back to null for a missing half', function (): void {
    config()->set('voice.provider', 'local');
    config()->set('voice.adapters', ['local' => ['stt' => BindingTestRecogniser::class]]);

    expect(app(SpeechToTextInterface::class))->toBeInstanceOf(BindingTestRecogniser::class)
        ->and(app(TextToSpeechInterface::class))->toBeInstanceOf(NullTextToSpeech::class);

    config()->set('voice.adapters', ['local' => ['tts' => BindingTestSynthesiser::class]]);

    expect(app(TextToSpeechInterface::class))->toBeInstanceOf(BindingTestSynthesiser::class);
});

it('fails loudly for an unknown provider or an adapter of the wrong kind', function (): void {
    config()->set('voice.provider', 'paid-cloud');
    expect(fn () => app(SpeechToTextInterface::class))->toThrow(InvalidArgumentException::class, 'Unknown voice provider');

    config()->set('voice.provider', 'local');
    config()->set('voice.adapters', ['local' => ['stt' => BindingTestSynthesiser::class]]);
    expect(fn () => app(SpeechToTextInterface::class))->toThrow(InvalidArgumentException::class, 'must implement');
});

it('the null adapters answer offline', function (): void {
    $transcript = (new NullSpeechToText)->transcribe('/tmp/none.webm', 'en');
    $audio = (new NullTextToSpeech)->synthesize('Hello', 'en', new VoiceSpec(null, null));

    expect($transcript->text)->toBe('')
        ->and($transcript->confidence)->toBeNull()
        ->and($transcript->offline)->toBeTrue()
        ->and($audio->path)->toBeNull()
        ->and($audio->offline)->toBeTrue();
});

it('shares the provider name with every Inertia page', function (): void {
    $this->get('/login')->assertInertia(fn ($page) => $page->where('voiceProvider', 'browser'));

    config()->set('voice.provider', null);
    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertInertia(fn ($page) => $page->where('voiceProvider', 'null'));
});
