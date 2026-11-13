<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\Living\LivingBodyResource;
use App\Services\Living\LivingBodyService;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Living Body page (handover 19, contract C6): a whole person breathing,
 * beating and digesting in real time.
 *
 * Read-only and parameterless, so there is no FormRequest. Scenario, layers,
 * speed and the selected organ are page state that never reaches the server.
 */
final class LivingBodyController extends Controller
{
    public function __construct(private readonly LivingBodyService $living) {}

    public function index(): Response
    {
        $scene = $this->living->scene(App::getLocale());

        return Inertia::render('LivingBody', (new LivingBodyResource($scene))->resolve());
    }
}
