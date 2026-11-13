<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AI\StudyPlanRequest;
use App\Http\Resources\AI\AgentResource;
use App\Http\Resources\AI\StudyPlanResource;
use App\Services\AI\Agents\AgentRegistry;
use App\Services\AI\Agents\StudyCoachAgent;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\App;

/**
 * The AI agents (handover 18 §2.5, C3).
 *
 * Thin: FormRequest → agent service → Resource (invariant 7). No try/catch — the
 * agents degrade to their offline path on a provider failure themselves, and
 * anything else is the exception handler's to render.
 */
final class AgentController extends Controller
{
    /**
     * @return AnonymousResourceCollection<int, AgentResource>
     */
    public function index(AgentRegistry $registry): AnonymousResourceCollection
    {
        return AgentResource::collection($registry->all(App::getLocale()));
    }

    public function studyPlan(StudyPlanRequest $request, StudyCoachAgent $coach): StudyPlanResource
    {
        return new StudyPlanResource($coach->plan($request->student(), locale: App::getLocale()));
    }
}
