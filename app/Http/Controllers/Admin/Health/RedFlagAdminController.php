<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Health;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Health\UpdateRedFlagRequest;
use App\Http\Resources\Admin\Health\AdminRedFlagResource;
use App\Models\RedFlag;
use App\Models\User;
use App\Services\Health\HealthEditorService;
use App\Services\Health\HealthReviewService;
use App\Services\Health\InvalidReviewTransition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Red flags (handover 36): edit and approve. Like statements, red flags are
 * seeded from sourced data files and approved only by an administrator.
 */
final class RedFlagAdminController extends Controller
{
    public function __construct(
        private readonly HealthEditorService $editor,
        private readonly HealthReviewService $review,
        private readonly HealthAdminText $text,
    ) {}

    public function index(): Response
    {
        Gate::authorize('viewAny', RedFlag::class);

        return Inertia::render('Admin/Health/RedFlags/Index', [
            'redFlags' => AdminRedFlagResource::collection($this->editor->paginateRedFlags()),
        ]);
    }

    public function edit(RedFlag $redFlag): Response
    {
        Gate::authorize('update', $redFlag);

        $redFlag->loadMissing(['source', 'bodySystem']);

        return Inertia::render('Admin/Health/RedFlags/Edit', [
            'redFlag' => (new AdminRedFlagResource($redFlag))->resolve(),
            'bn' => $this->editor->bnValues($redFlag, UpdateRedFlagRequest::BN_FIELDS),
            'options' => [
                'sources' => $this->editor->sourceOptions(),
                'bodySystems' => $this->editor->bodySystemOptions(),
            ],
        ]);
    }

    public function update(UpdateRedFlagRequest $request, RedFlag $redFlag): RedirectResponse
    {
        $this->editor->updateRedFlag($redFlag, $request->flagAttributes(), $request->translationsBn());

        return back()->with('success', $this->text->get('flash.saved'));
    }

    public function approve(Request $request, RedFlag $redFlag): RedirectResponse
    {
        Gate::authorize('approve', $redFlag);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        try {
            $this->review->approveRedFlag($redFlag, $user);
        } catch (InvalidReviewTransition) {
            throw ValidationException::withMessages(['status' => $this->text->get('errors.transition')]);
        }

        return back()->with('success', $this->text->get('flash.approved'));
    }
}
