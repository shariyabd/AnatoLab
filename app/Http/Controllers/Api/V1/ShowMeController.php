<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Demo\CompleteShowMeRequest;
use App\Http\Requests\Demo\MatchShowMeRequest;
use App\Http\Requests\Demo\ShowMeOptionsRequest;
use App\Http\Requests\Demo\ShowMeRequest;
use App\Http\Resources\Demo\DemonstrationScriptResource;
use App\Http\Resources\Demo\ShowMeOfferResource;
use App\Http\Resources\Demo\ShowMeOptionResource;
use App\Services\Demo\ShowMeQuery;
use App\Services\Demo\ShowMeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * "Show me" demonstrations (handover 30). Thin: FormRequest → ShowMeService
 * → Resource, with the locale read here and passed in.
 */
final class ShowMeController extends Controller
{
    public function __construct(private readonly ShowMeService $showMe) {}

    public function show(ShowMeRequest $request): DemonstrationScriptResource
    {
        $script = $this->showMe->script(
            user: $request->learner(),
            stage: $request->organ(),
            locale: App::getLocale(),
            pathwaySlug: $request->pathwaySlug(),
            text: $request->queryText(),
            structure: $request->structure(),
        ) ?? throw new NotFoundHttpException('Nothing on this organ can be demonstrated for that request.');

        return new DemonstrationScriptResource($script);
    }

    public function match(MatchShowMeRequest $request): JsonResponse
    {
        $offer = $this->showMe->match(new ShowMeQuery(
            user: $request->learner(),
            text: $request->queryText(),
            locale: App::getLocale(),
            organ: $request->organ(),
            structure: $request->structure(),
        ));

        return response()->json([
            'data' => ['offer' => $offer === null ? null : (new ShowMeOfferResource($offer))->resolve($request)],
        ]);
    }

    /**
     * @return AnonymousResourceCollection<int, ShowMeOptionResource>
     */
    public function options(ShowMeOptionsRequest $request): AnonymousResourceCollection
    {
        return ShowMeOptionResource::collection(
            $this->showMe->options($request->organ(), $request->structure(), App::getLocale()),
        );
    }

    public function complete(CompleteShowMeRequest $request): Response
    {
        $this->showMe->recordCompletion($request->learner(), $request->pathwaySlug(), $request->stepsSeen());

        return response()->noContent();
    }
}
