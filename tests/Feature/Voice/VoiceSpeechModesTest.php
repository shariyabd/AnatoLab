<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    $this->user = User::factory()->create();
});

function voiceClip(string $name = 'clip.webm', string $mime = 'audio/webm', int $kilobytes = 20): UploadedFile
{
    return UploadedFile::fake()->create($name, $kilobytes, $mime);
}

it('tells the client to use the browser in browser mode', function (): void {
    config()->set('voice.provider', 'browser');

    $this->actingAs($this->user)
        ->post(route('api.v1.voice.transcribe'), ['audio' => voiceClip(), 'locale' => 'en'], ['Accept' => 'application/json'])
        ->assertStatus(409)
        ->assertExactJson(['data' => ['useBrowser' => true]]);

    $this->actingAs($this->user)
        ->postJson(route('api.v1.voice.speak'), ['text' => 'The heart has four chambers.', 'locale' => 'en'])
        ->assertStatus(409)
        ->assertExactJson(['data' => ['useBrowser' => true]]);

    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('refuses in browser mode even before validating the body', function (): void {
    config()->set('voice.provider', 'browser');

    $this->actingAs($this->user)
        ->postJson(route('api.v1.voice.transcribe'), [])
        ->assertStatus(409);
});

it('answers offline with empty text in null mode', function (): void {
    config()->set('voice.provider', 'null');

    $this->actingAs($this->user)
        ->post(route('api.v1.voice.transcribe'), ['audio' => voiceClip(), 'locale' => 'bn'], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertExactJson(['data' => ['text' => '', 'confidence' => null, 'source' => 'offline']]);

    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('falls back to the browser voice when the null synthesiser makes no audio', function (): void {
    config()->set('voice.provider', 'null');

    $this->actingAs($this->user)
        ->postJson(route('api.v1.voice.speak'), ['text' => 'হৃৎপিণ্ড', 'locale' => 'bn'])
        ->assertStatus(409)
        ->assertExactJson(['data' => ['useBrowser' => true, 'offline' => true]]);
});

it('requires a signed-in user', function (): void {
    $this->postJson(route('api.v1.voice.transcribe'), [])->assertUnauthorized();
    $this->postJson(route('api.v1.voice.speak'), [])->assertUnauthorized();
});
