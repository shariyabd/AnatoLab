<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\Assessment\CertificateResource;
use App\Services\Assessment\AssessmentSessionService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Public certificate verification: anyone with the code may confirm it.
 *
 * No auth and nothing read from the request but the code in the path, so no
 * FormRequest; an unknown or malformed code is a 404 that still renders the
 * verification page, saying plainly that the code does not match.
 */
final class CertificateController extends Controller
{
    public function __construct(private readonly AssessmentSessionService $sessions) {}

    public function show(Request $request, string $code): Response|SymfonyResponse
    {
        $certificate = $this->sessions->findCertificate($code);

        if ($certificate === null) {
            // Still a 404, but on the verification page itself: someone
            // checking a code needs "this code is not ours", not "page not found".
            return Inertia::render('Certificates/Show', [
                'certificate' => null,
                'code' => strtoupper($code),
            ])->toResponse($request)->setStatusCode(SymfonyResponse::HTTP_NOT_FOUND);
        }

        return Inertia::render('Certificates/Show', [
            'certificate' => (new CertificateResource($certificate))->resolve($request),
            'code' => $certificate->code,
        ]);
    }
}
