<?php

declare(strict_types=1);

namespace App\Services\Search;

/**
 * One row in the command palette.
 *
 * `href` is built here rather than on the client for the reason
 * RecommendationResource gives: a client that assembles URLs from a type and a
 * slug is how a result ends up pointing at a route that was renamed.
 */
final readonly class SearchResult
{
    public const TYPE_ORGAN = 'organ';

    public const TYPE_STRUCTURE = 'structure';

    public const TYPE_LESSON = 'lesson';

    public const TYPE_QUIZ = 'quiz';

    public function __construct(
        public string $type,
        public string $title,
        public ?string $subtitle,
        public string $href,
    ) {}
}
