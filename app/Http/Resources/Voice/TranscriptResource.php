<?php

declare(strict_types=1);

namespace App\Http\Resources\Voice;

use App\Contracts\Transcript;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * `{text, confidence, source}`; source is "offline" when no recogniser ran.
 *
 * @property Transcript $resource
 */
final class TranscriptResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'text' => $this->resource->text,
            'confidence' => $this->resource->confidence,
            'source' => $this->resource->offline ? 'offline' : 'server',
        ];
    }
}
