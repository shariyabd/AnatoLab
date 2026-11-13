<?php

declare(strict_types=1);

namespace App\Http\Resources\Body;

use App\Enums\CommunicationChannel;
use App\Http\Resources\Concerns\TranslatesContent;
use App\Models\OrganStory;
use App\Support\I18n\LocalizedJson;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An organ's story in the application locale (handover 19, contract C4).
 *
 * Mirrors `OrganStoryDto` in resources/js/types/body.ts. JSON lists are
 * re-shaped rather than passed through: they are content a person authored,
 * and a row missing a key must not reach a component typed to expect it.
 * Icons and channels always come from the English row; only prose is
 * translated (App\Support\I18n\LocalizedJson).
 *
 * @mixin OrganStory
 */
final class OrganStoryResource extends JsonResource
{
    use TranslatesContent;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->preloadTranslations();

        $locale = self::locale();

        return [
            'howItWorks' => (string) $this->translated('how_it_works'),
            'needs' => self::cards(LocalizedJson::field($this->resource, 'needs', $locale)),
            'harms' => self::cards(LocalizedJson::field($this->resource, 'harms', $locale)),
            'communication' => self::links(LocalizedJson::field($this->resource, 'communication', $locale)),
            'narration' => (string) $this->translated('narration'),
            'dailyNumbers' => self::numbers(LocalizedJson::field($this->resource, 'daily_numbers', $locale)),
        ];
    }

    /**
     * @return list<array{icon: string, title: string, detail: string}>
     */
    private static function cards(mixed $rows): array
    {
        $clean = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (! is_array($row) || ! is_string($row['title'] ?? null) || ! is_string($row['detail'] ?? null)) {
                continue;
            }

            $clean[] = [
                'icon' => is_string($row['icon'] ?? null) ? $row['icon'] : 'info',
                'title' => $row['title'],
                'detail' => $row['detail'],
            ];
        }

        return $clean;
    }

    /**
     * @return list<array{partner: string, organ: string|null, channel: string, message: string}>
     */
    private static function links(mixed $rows): array
    {
        $clean = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (! is_array($row) || ! is_string($row['partner'] ?? null) || ! is_string($row['message'] ?? null)) {
                continue;
            }

            $channel = CommunicationChannel::tryFrom(is_string($row['channel'] ?? null) ? $row['channel'] : '');

            if ($channel === null) {
                continue;
            }

            $clean[] = [
                'partner' => $row['partner'],
                'organ' => is_string($row['organ'] ?? null) && $row['organ'] !== '' ? $row['organ'] : null,
                'channel' => $channel->value,
                'message' => $row['message'],
            ];
        }

        return $clean;
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private static function numbers(mixed $rows): array
    {
        $clean = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (! is_array($row) || ! is_string($row['label'] ?? null) || ! is_string($row['value'] ?? null)) {
                continue;
            }

            $clean[] = ['label' => $row['label'], 'value' => $row['value']];
        }

        return $clean;
    }
}
