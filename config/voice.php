<?php

declare(strict_types=1);

/*
|-------------------------------------------------------------------------------
| Voice tutor — Handover 23 (Final PRD 5.1, §15)
|-------------------------------------------------------------------------------
|
| `provider` decides where speech is recognised and synthesised:
|
|   browser  the default. The browser's own Web Speech does both; nothing is
|            recorded or uploaded, and the server endpoints answer 409
|            `{data:{useBrowser:true}}`.
|   null     offline. The server endpoints run the null adapters: an empty
|            transcript with source "offline", and no audio.
|   <key>    a server adapter named under `adapters` below: a class
|            implementing SpeechToTextInterface and/or TextToSpeechInterface.
|            None ships; a local/open-source or free-tier one plugs in here.
|
| `VOICE_PROVIDER=null` reaches PHP as null (env() converts the string), so
| VoiceServiceProvider treats a null value as the `null` provider.
|
*/

return [

    'provider' => env('VOICE_PROVIDER', 'browser'),

    /*
    | Adapter key => ['stt' => class-string|null, 'tts' => class-string|null].
    | A missing half falls back to the null adapter for that direction.
    */
    'adapters' => [],

    'max_upload_seconds' => (int) env('VOICE_MAX_UPLOAD_SECONDS', 30),

    'max_upload_kilobytes' => 2048,

    'max_speak_characters' => 1200,

    /* Requests per minute per user to transcribe and speak (limiter `voice`). */
    'rate_limit_per_minute' => 20,

    /* Where uploaded audio waits while it is transcribed; deleted afterwards. */
    'temp_disk' => 'local',

    'temp_directory' => 'voice-tmp',

];
