<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\MissionStatus;
use App\Enums\MissionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMissionRequest;
use App\Http\Requests\Admin\UpdateMissionRequest;
use App\Http\Resources\Admin\AdminMissionResource;
use App\Models\Mission;
use App\Services\Admin\AdminLookupService;
use App\Services\Assessment\MissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

/**
 * Mission CRUD and publication.
 *
 * The mission editor is the only screen that renders a target sequence.
 * AdminMissionResource emits `configuration` only when
 * MissionPolicy::viewTargetSequence() allows it, so the exposure is decided by
 * the policy rather than by which route reached the Resource
 * (invariant 4, docs/architecture.md §14).
 */
final class MissionAdminController extends Controller
{
    public function __construct(
        private readonly MissionService $missions,
        private readonly AdminLookupService $lookups,
    ) {}

    public function index(): Response
    {
        Gate::authorize('viewAny', Mission::class);

        return Inertia::render('Admin/Missions/Index', [
            'missions' => AdminMissionResource::collection($this->missions->paginateAll()),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Mission::class);

        return Inertia::render('Admin/Missions/Edit', [
            'mission' => null,
            'options' => $this->formOptions(),
        ]);
    }

    public function store(StoreMissionRequest $request): RedirectResponse
    {
        $mission = $this->missions->create($request->validated());

        return redirect()
            ->route('admin.missions.edit', $mission)
            ->with('success', __('admin.flash.mission.created', ['name' => $mission->translated('title')]));
    }

    public function edit(Mission $mission): Response
    {
        Gate::authorize('update', $mission);

        return Inertia::render('Admin/Missions/Edit', [
            // resolve(): unwrapped, the shape the editor reads (see QuestionAdminController::edit).
            'mission' => (new AdminMissionResource($mission->loadMissing('organ')))->resolve(),
            'options' => $this->formOptions(),
        ]);
    }

    public function update(UpdateMissionRequest $request, Mission $mission): RedirectResponse
    {
        $this->missions->update($mission, $request->validated());

        return back()->with('success', __('admin.flash.saved'));
    }

    /**
     * Publish or unpublish.
     *
     * The service refuses to publish a configuration it could not score — a
     * mission naming a structure the organ does not publish would dead-end on
     * its first step. That comes back as a field error rather than a 500,
     * because it is something the admin can fix in the editor they are looking
     * at.
     */
    public function status(Request $request, Mission $mission): RedirectResponse
    {
        Gate::authorize('publish', $mission);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(MissionStatus::class)],
        ]);

        $status = MissionStatus::from($validated['status']);

        try {
            $this->missions->setStatus($mission, $status);
        } catch (InvalidArgumentException) {
            // The service's message is for logs; the admin reads it in their language.
            throw ValidationException::withMessages(['configuration' => __('admin.validation.mission_unresolvable')]);
        }

        return back()->with('success', __(
            $status === MissionStatus::Published ? 'admin.flash.mission.published' : 'admin.flash.mission.unpublished',
            ['name' => $mission->translated('title')],
        ));
    }

    public function destroy(Mission $mission): RedirectResponse
    {
        Gate::authorize('delete', $mission);

        $name = $mission->translated('title');

        $this->missions->delete($mission);

        return redirect()
            ->route('admin.missions.index')
            ->with('success', __('admin.flash.mission.deleted', ['name' => $name]));
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'organs' => $this->lookups->organOptions(App::getLocale()),
            'types' => array_map(
                static fn (MissionType $case): array => ['value' => $case->value, 'label' => $case->label()],
                MissionType::cases(),
            ),
            'statuses' => MissionStatus::values(),
        ];
    }
}
