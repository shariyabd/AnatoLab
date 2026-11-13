<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Flashcards\FlashcardRequest;
use App\Http\Resources\Flashcards\FlashcardStatsResource;
use App\Services\Progress\FlashcardService;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The flashcard review session page, `/review` (handover 18, C4).
 *
 * Only the deck's stats arrive as a prop. The queue itself is fetched from
 * `GET /api/v1/flashcards/due` after mount, because it changes under the page:
 * "Add my weak areas" and each grade reshape it, and one code path for the
 * queue beats a prop that is stale after the first click.
 */
final class ReviewController extends Controller
{
    public function __construct(private readonly FlashcardService $flashcards) {}

    public function __invoke(FlashcardRequest $request): Response
    {
        return Inertia::render('Review/Index', [
            'stats' => fn (): array => (new FlashcardStatsResource(
                $this->flashcards->stats($request->student(), CarbonImmutable::now())
            ))->resolve($request),
        ]);
    }
}
