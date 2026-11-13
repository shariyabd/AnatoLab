<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\Atlas\AtlasLayerResource;
use App\Http\Resources\Atlas\AtlasOrganResource;
use App\Services\Anatomy\AtlasService;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Body Atlas page (handover 18 C6; the BodyParts3D body from handover 19):
 * the whole body in layers, every organ selectable.
 *
 * Read-only and parameterless, so there is no FormRequest. The `?organ=slug`
 * deep link is read by the page itself — it only chooses which organ the
 * client selects first, and every organ it could name is already in `organs`.
 */
final class AtlasController extends Controller
{
    public function __construct(private readonly AtlasService $atlas) {}

    public function index(): Response
    {
        $locale = App::getLocale();
        $entries = $this->atlas->entries($locale);

        return Inertia::render('Atlas', [
            // Plain arrays, not Resource objects, for the reason
            // ExploreController::payload() gives: the objects the composable
            // hands to the atlas library must be the DTOs themselves, with no
            // `data` wrapper for the client to remember to unwrap.
            'organs' => AtlasOrganResource::collection($entries)->resolve(),
            'layers' => AtlasLayerResource::collection($this->atlas->layers())->resolve(),
            'systems' => $this->atlas->systems($entries, $locale),
        ]);
    }
}
