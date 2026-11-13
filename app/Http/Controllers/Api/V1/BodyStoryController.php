<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Body\BodyStoryResource;
use App\Services\Anatomy\BodyStoryService;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * An organ's story and conditions, in the request's locale (handover 19, C4).
 *
 * Read-only and addressed by slug, so there is no FormRequest; route model
 * binding is not used for the reason AnatomyController gives — the organ comes
 * from AnatomyService's per-locale cache.
 */
final class BodyStoryController extends Controller
{
    public function __construct(private readonly BodyStoryService $stories) {}

    public function __invoke(string $organ): BodyStoryResource
    {
        $found = $this->stories->forPublishedSlug($organ, App::getLocale());

        if ($found === null) {
            throw new NotFoundHttpException('No published organ matches that slug.');
        }

        return new BodyStoryResource($found);
    }
}
