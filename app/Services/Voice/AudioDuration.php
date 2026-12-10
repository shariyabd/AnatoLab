<?php

declare(strict_types=1);

namespace App\Services\Voice;

/**
 * Reads a clip's length where the container states it exactly (handover 23).
 *
 * Only RIFF/WAVE: its `fmt ` chunk gives the byte rate and its `data` chunk
 * the byte count. webm and ogg carry no reliable length without decoding, so
 * those return null and the 2 MB cap plus the recorder's own duration bound them.
 */
final class AudioDuration
{
    private const MAX_CHUNKS = 64;

    public static function wavSeconds(string $path): ?float
    {
        if ($path === '' || ! is_file($path)) {
            return null;
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return null;
        }

        try {
            $header = fread($handle, 12);

            if ($header === false || strlen($header) < 12 || substr($header, 0, 4) !== 'RIFF' || substr($header, 8, 4) !== 'WAVE') {
                return null;
            }

            $byteRate = null;

            for ($i = 0; $i < self::MAX_CHUNKS; $i++) {
                $chunk = fread($handle, 8);

                if ($chunk === false || strlen($chunk) < 8) {
                    return null;
                }

                $id = substr($chunk, 0, 4);
                $size = unpack('V', substr($chunk, 4, 4));
                $size = is_array($size) ? (int) $size[1] : 0;

                if ($id === 'fmt ') {
                    $format = fread($handle, max(16, $size));

                    if ($format === false || strlen($format) < 12) {
                        return null;
                    }

                    $rate = unpack('V', substr($format, 8, 4));
                    $byteRate = is_array($rate) ? (int) $rate[1] : null;

                    continue;
                }

                if ($id === 'data') {
                    return $byteRate === null || $byteRate <= 0 ? null : $size / $byteRate;
                }

                // Chunks are word-aligned.
                fseek($handle, $size + ($size % 2), SEEK_CUR);
            }

            return null;
        } finally {
            fclose($handle);
        }
    }
}
