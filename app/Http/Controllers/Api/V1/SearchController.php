<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Search\SearchRequest;
use App\Http\Resources\Search\SearchResultResource;
use App\Services\Search\SearchService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\App;

/**
 * GET /api/v1/search?q= — the command palette's backend (handover 18, C7).
 *
 * Thin by construction (invariant 7): a FormRequest in, a service call, a
 * Resource out. Results are not personal, so no user is passed down.
 */
final class SearchController extends Controller
{
    public function __construct(private readonly SearchService $search) {}

    public function __invoke(SearchRequest $request): AnonymousResourceCollection
    {
        return SearchResultResource::collection(
            $this->search->search($request->term(), SearchService::PER_TYPE, App::getLocale()),
        );
    }
}
