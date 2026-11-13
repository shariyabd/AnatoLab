<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Flashcards\DueFlashcardsRequest;
use App\Http\Requests\Flashcards\FlashcardRequest;
use App\Http\Requests\Flashcards\ReviewFlashcardRequest;
use App\Http\Requests\Flashcards\StoreFlashcardRequest;
use App\Http\Resources\Flashcards\DueFlashcardResource;
use App\Http\Resources\Flashcards\FlashcardCardResource;
use App\Http\Resources\Flashcards\FlashcardReviewResource;
use App\Http\Resources\Flashcards\FlashcardStatsResource;
use App\Services\Progress\FlashcardService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Spaced-repetition flashcards (handover 18, contract C4).
 *
 *   GET  /api/v1/flashcards/due?limit=          the review queue
 *   GET  /api/v1/flashcards/stats               {due, total, reviewedToday, nextDueAt}
 *   POST /api/v1/flashcards                     {structure_id} → add one card
 *   POST /api/v1/flashcards/from-weak-areas     add up to ten weakest structures
 *   POST /api/v1/flashcards/{id}/review         {grade}
 *
 * Thin by construction (invariant 7): FormRequest in, FlashcardService call,
 * Resource out. The clock is read here, once, and passed down.
 */
final class FlashcardController extends Controller
{
    public function __construct(private readonly FlashcardService $flashcards) {}

    public function due(DueFlashcardsRequest $request): AnonymousResourceCollection
    {
        return DueFlashcardResource::collection(
            $this->flashcards->due($request->student(), CarbonImmutable::now(), $request->limit())
        );
    }

    public function stats(FlashcardRequest $request): FlashcardStatsResource
    {
        return new FlashcardStatsResource(
            $this->flashcards->stats($request->student(), CarbonImmutable::now())
        );
    }

    public function store(StoreFlashcardRequest $request): JsonResponse
    {
        [$card, $created] = $this->flashcards->add(
            $request->student(),
            $request->structureId(),
            CarbonImmutable::now(),
        );

        return (new FlashcardCardResource($card))
            ->additional(['created' => $created])
            ->response()
            ->setStatusCode($created ? 201 : 200);
    }

    public function fromWeakAreas(FlashcardRequest $request): JsonResponse
    {
        $student = $request->student();
        $now = CarbonImmutable::now();

        $added = $this->flashcards->addWeakAreas($student, $now);

        return new JsonResponse([
            'data' => [
                'added' => $added,
                'stats' => (new FlashcardStatsResource($this->flashcards->stats($student, $now)))->resolve($request),
            ],
        ]);
    }

    /**
     * Another student's card is a 404, the same as a card that does not
     * exist: whether an id belongs to someone is not this student's business.
     */
    public function review(ReviewFlashcardRequest $request, int $card): FlashcardReviewResource|JsonResponse
    {
        $student = $request->student();
        $found = $this->flashcards->findOwned($student, $card);

        if ($found === null) {
            throw new NotFoundHttpException('No such flashcard.');
        }

        $outcome = $this->flashcards->review($student, $found, $request->grade(), CarbonImmutable::now());

        if ($outcome === null) {
            return new JsonResponse(['message' => 'This card is not due yet.'], 409);
        }

        return new FlashcardReviewResource($outcome);
    }
}
