<?php

declare(strict_types=1);

use App\Contracts\SpeechAudio;
use App\Contracts\SpeechToTextInterface;
use App\Contracts\TextToSpeechInterface;
use App\Contracts\Transcript;
use App\Contracts\VoiceSpec;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Records what it was given and what it could see on disk while running. */
final class FakeRecogniser implements SpeechToTextInterface
{
    /** @var list<array{path: string, locale: string, existed: bool}> */
    public array $calls = [];

    public bool $fail = false;

    public function transcribe(string $audioPath, string $locale): Transcript
    {
        $this->calls[] = ['path' => $audioPath, 'locale' => $locale, 'existed' => is_file($audioPath)];

        if ($this->fail) {
            throw new RuntimeException('recogniser crashed');
        }

        return new Transcript('what is the left ventricle', 0.92, false);
    }
}

final class FakeSynthesiser implements TextToSpeechInterface
{
    /** @var list<array{text: string, locale: string, voice: VoiceSpec}> */
    public array $calls = [];

    public function synthesize(string $text, string $locale, VoiceSpec $voice): SpeechAudio
    {
        $this->calls[] = ['text' => $text, 'locale' => $locale, 'voice' => $voice];
        $path = tempnam(sys_get_temp_dir(), 'tts');
        file_put_contents((string) $path, 'RIFF-audio-bytes');

        return new SpeechAudio((string) $path, 'audio/wav', false);
    }
}

/** A RIFF/WAVE header for `$seconds` of 8 kHz mono 8-bit audio, with no samples. */
function wavHeader(float $seconds): string
{
    $byteRate = 8000;
    $dataSize = (int) round($seconds * $byteRate);

    return 'RIFF'.pack('V', 36 + $dataSize).'WAVE'
        .'fmt '.pack('V', 16).pack('v', 1).pack('v', 1).pack('V', 8000).pack('V', $byteRate).pack('v', 1).pack('v', 8)
        .'data'.pack('V', $dataSize);
}

function wavClip(float $seconds): UploadedFile
{
    return UploadedFile::fake()->createWithContent('clip.wav', wavHeader($seconds))->mimeType('audio/wav');
}

beforeEach(function (): void {
    Storage::fake('local');
    config()->set('voice.provider', 'local');
    config()->set('voice.adapters', ['local' => ['stt' => FakeRecogniser::class, 'tts' => FakeSynthesiser::class]]);

    $this->recogniser = new FakeRecogniser;
    $this->synthesiser = new FakeSynthesiser;
    app()->instance(FakeRecogniser::class, $this->recogniser);
    app()->instance(FakeSynthesiser::class, $this->synthesiser);

    $this->user = User::factory()->create();
});

function transcribe(mixed $test, array $body): Illuminate\Testing\TestResponse
{
    return $test->actingAs($test->user)->post(route('api.v1.voice.transcribe'), $body, ['Accept' => 'application/json']);
}

describe('transcribe', function (): void {
    it('transcribes a clip through the bound recogniser in the request locale', function (): void {
        transcribe($this, [
            'audio' => UploadedFile::fake()->create('clip.webm', 40, 'audio/webm'),
            'locale' => 'bn',
            'duration' => 4.2,
        ])
            ->assertOk()
            ->assertExactJson(['data' => [
                'text' => 'what is the left ventricle',
                'confidence' => 0.92,
                'source' => 'server',
            ]]);

        expect($this->recogniser->calls)->toHaveCount(1)
            ->and($this->recogniser->calls[0]['locale'])->toBe('bn')
            ->and($this->recogniser->calls[0]['existed'])->toBeTrue();
    });

    it('deletes the staged audio after a transcription', function (): void {
        transcribe($this, ['audio' => wavClip(3.0), 'locale' => 'en'])->assertOk();

        expect($this->recogniser->calls[0]['existed'])->toBeTrue()
            ->and(is_file($this->recogniser->calls[0]['path']))->toBeFalse()
            ->and(Storage::disk('local')->allFiles())->toBe([]);
    });

    it('deletes the staged audio when the recogniser throws', function (): void {
        $this->recogniser->fail = true;
        $this->withoutExceptionHandling();

        expect(fn () => transcribe($this, ['audio' => wavClip(2.0), 'locale' => 'en']))
            ->toThrow(RuntimeException::class, 'recogniser crashed');

        expect($this->recogniser->calls[0]['existed'])->toBeTrue()
            ->and(Storage::disk('local')->allFiles())->toBe([]);
    });

    it('rejects a clip over the limits with 422 and stores nothing', function (array $body, string $field): void {
        transcribe($this, $body)->assertUnprocessable()->assertJsonValidationErrors($field);

        expect($this->recogniser->calls)->toBe([])
            ->and(Storage::disk('local')->allFiles())->toBe([]);
    })->with([
        'reported longer than 30 s' => [fn (): array => ['audio' => UploadedFile::fake()->create('a.webm', 40, 'audio/webm'), 'locale' => 'en', 'duration' => 31], 'duration'],
        'a WAV header saying 31 s' => [fn (): array => ['audio' => wavClip(31.0), 'locale' => 'en'], 'audio'],
        'larger than 2 MB' => [fn (): array => ['audio' => UploadedFile::fake()->create('a.webm', 2049, 'audio/webm'), 'locale' => 'en'], 'audio'],
        'not audio' => [fn (): array => ['audio' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), 'locale' => 'en'], 'audio'],
        'an mp3' => [fn (): array => ['audio' => UploadedFile::fake()->create('a.mp3', 10, 'audio/mpeg'), 'locale' => 'en'], 'audio'],
        'no audio' => [fn (): array => ['locale' => 'en'], 'audio'],
        'unknown locale' => [fn (): array => ['audio' => UploadedFile::fake()->create('a.webm', 10, 'audio/webm'), 'locale' => 'fr'], 'locale'],
    ]);

    it('accepts webm, ogg and wav', function (UploadedFile $clip): void {
        transcribe($this, ['audio' => $clip, 'locale' => 'en'])->assertOk();
    })->with([
        'webm' => fn (): UploadedFile => UploadedFile::fake()->create('a.webm', 10, 'audio/webm'),
        'ogg' => fn (): UploadedFile => UploadedFile::fake()->create('a.ogg', 10, 'audio/ogg'),
        'wav at exactly 30 s' => fn (): UploadedFile => wavClip(30.0),
    ]);

    it('limits each learner to 20 speech requests a minute', function (): void {
        for ($i = 0; $i < 20; $i++) {
            transcribe($this, ['audio' => UploadedFile::fake()->create('a.webm', 5, 'audio/webm'), 'locale' => 'en'])->assertOk();
        }

        transcribe($this, ['audio' => UploadedFile::fake()->create('a.webm', 5, 'audio/webm'), 'locale' => 'en'])
            ->assertStatus(429);

        // Another learner has a bucket of their own.
        $this->actingAs(User::factory()->create())
            ->post(route('api.v1.voice.transcribe'), ['audio' => UploadedFile::fake()->create('a.webm', 5, 'audio/webm'), 'locale' => 'en'], ['Accept' => 'application/json'])
            ->assertOk();
    });
});

describe('speak', function (): void {
    it('streams the synthesised audio and passes the voice through', function (): void {
        $response = $this->actingAs($this->user)
            ->postJson(route('api.v1.voice.speak'), [
                'text' => '  The heart has four chambers.  ',
                'locale' => 'en',
                'voice_id' => 'narrator-1',
                'gender' => 'female',
                'rate' => 1.1,
            ])
            ->assertOk()
            ->assertHeader('Content-Type', 'audio/wav');

        expect($response->baseResponse->getFile()->getPathname())->toBeString();

        $call = $this->synthesiser->calls[0];
        expect($call['text'])->toBe('The heart has four chambers.')
            ->and($call['voice']->voiceId)->toBe('narrator-1')
            ->and($call['voice']->gender)->toBe('female')
            ->and($call['voice']->rate)->toBe(1.1);
    });

    it('treats gender any as no preference', function (): void {
        $this->actingAs($this->user)
            ->postJson(route('api.v1.voice.speak'), ['text' => 'Hello', 'locale' => 'en', 'gender' => 'any'])
            ->assertOk();

        expect($this->synthesiser->calls[0]['voice']->gender)->toBeNull();
    });

    it('validates the text and voice', function (array $body, string $field): void {
        $this->actingAs($this->user)
            ->postJson(route('api.v1.voice.speak'), $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    })->with([
        'no text' => [['locale' => 'en'], 'text'],
        'text over 1200 characters' => [['text' => str_repeat('a', 1201), 'locale' => 'en'], 'text'],
        'rate out of range' => [['text' => 'Hi', 'locale' => 'en', 'rate' => 2], 'rate'],
        'unknown gender' => [['text' => 'Hi', 'locale' => 'en', 'gender' => 'robot'], 'gender'],
    ]);
});
