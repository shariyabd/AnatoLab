<?php

declare(strict_types=1);

namespace App\Services\Health;

use App\Models\HealthSource;

/**
 * The citation shown beside a health statement or red flag.
 */
final readonly class HealthSourceView
{
    public function __construct(
        public string $title,
        public string $publisher,
        public string $url,
        public int $trustTier,
    ) {}

    public static function fromModel(HealthSource $source): self
    {
        return new self($source->title, $source->publisher, $source->url, $source->trust_tier);
    }

    /**
     * @return array{title: string, publisher: string, url: string, trustTier: int}
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'publisher' => $this->publisher,
            'url' => $this->url,
            'trustTier' => $this->trustTier,
        ];
    }
}
