<?php

declare(strict_types=1);

namespace App\Http\Requests\Voice;

use App\Services\Voice\AudioDuration;
use App\Support\I18n\Locale;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use UnexpectedValueException;

/**
 * POST /api/v1/voice/transcribe (handover 23).
 *
 * One short clip: webm, ogg or wav, at most VOICE_MAX_UPLOAD_SECONDS long and
 * 2 MB. `duration` is what the recorder measured; a WAV clip's own header is
 * also checked, since it states its length exactly.
 */
final class TranscribeRequest extends ServerSpeechRequest
{
    /** Content types a browser's MediaRecorder or a WAV encoder produces. */
    public const MIME_TYPES = [
        'audio/webm',
        'video/webm',
        'audio/ogg',
        'application/ogg',
        'audio/wav',
        'audio/x-wav',
        'audio/wave',
        'audio/vnd.wave',
    ];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'audio' => [
                'required',
                'file',
                'max:'.(int) config('voice.max_upload_kilobytes', 2048),
                'mimetypes:'.implode(',', self::MIME_TYPES),
            ],
            'locale' => ['required', 'string', Rule::in(Locale::values())],
            'duration' => ['sometimes', 'numeric', 'min:0', 'max:'.$this->maxSeconds()],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $audio = $this->file('audio');

                if ($validator->errors()->has('audio') || ! $audio instanceof UploadedFile) {
                    return;
                }

                $seconds = AudioDuration::wavSeconds((string) $audio->getRealPath());

                if ($seconds !== null && $seconds > $this->maxSeconds()) {
                    $validator->errors()->add('audio', __('validation.max.numeric', [
                        'attribute' => 'audio duration',
                        'max' => $this->maxSeconds(),
                    ]));
                }
            },
        ];
    }

    public function audio(): UploadedFile
    {
        $audio = $this->file('audio');

        if (! $audio instanceof UploadedFile) {
            // Unreachable after `required|file`; never transcribe nothing.
            throw new UnexpectedValueException('No audio clip was uploaded.');
        }

        return $audio;
    }

    private function maxSeconds(): int
    {
        return (int) config('voice.max_upload_seconds', 30);
    }
}
