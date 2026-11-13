<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ModelFormat;
use App\Enums\OrganStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOrganRequest;
use App\Http\Requests\Admin\TranslationRules;
use App\Http\Requests\Admin\UpdateOrganRequest;
use App\Http\Resources\Admin\AdminOrganResource;
use App\Models\Organ;
use App\Services\Admin\AdminLookupService;
use App\Services\Admin\ContentTranslationService;
use App\Services\Anatomy\AnatomyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Organ CRUD.
 *
 * Thin (invariant 7): validate in a FormRequest, authorize against the policy,
 * delegate to AnatomyService, return a Resource. No Eloquent write happens
 * here — the service owns the anatomy tables, and its observers keep the cache
 * honest on every save (docs/architecture.md §11).
 *
 * `Gate::authorize()` on the reads, and the FormRequest's own `authorize()` on
 * the writes. The `admin` middleware on the route group is a third thing and
 * replaces neither (docs/architecture.md §14).
 */
final class OrganAdminController extends Controller
{
    public function __construct(
        private readonly AnatomyService $anatomy,
        private readonly AdminLookupService $lookups,
        private readonly ContentTranslationService $translations,
    ) {}

    public function index(): Response
    {
        Gate::authorize('viewAny', Organ::class);

        $organs = $this->anatomy->paginateAllOrgans();

        return Inertia::render('Admin/Organs/Index', [
            'organs' => AdminOrganResource::collection($organs),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Organ::class);

        return Inertia::render('Admin/Organs/Edit', [
            'organ' => null,
            'options' => $this->formOptions(),
            'translations' => $this->translations->editorPayloads(Organ::class, null),
        ]);
    }

    public function store(StoreOrganRequest $request): RedirectResponse
    {
        $organ = $this->anatomy->createOrgan($request->safe()->except('translations'));
        $this->translations->saveAll($organ, TranslationRules::values($request));

        return redirect()
            ->route('admin.organs.edit', $organ)
            ->with('success', __('admin.flash.organ.created', ['name' => $organ->translated('name')]));
    }

    public function edit(Organ $organ): Response
    {
        Gate::authorize('update', $organ);

        $this->lookups->loadOrganForEdit($organ);

        return Inertia::render('Admin/Organs/Edit', [
            // resolve(): unwrapped, the shape the editor reads (see QuestionAdminController::edit).
            'organ' => (new AdminOrganResource($organ))->resolve(),
            'options' => $this->formOptions(),
            'translations' => $this->translations->editorPayloads(Organ::class, $organ),
        ]);
    }

    public function update(UpdateOrganRequest $request, Organ $organ): RedirectResponse
    {
        $this->anatomy->updateOrgan($organ, $request->safe()->except('translations'));
        $this->translations->saveAll($organ, TranslationRules::values($request));

        return back()->with('success', __('admin.flash.saved'));
    }

    /**
     * Publish or unpublish.
     *
     * Its own route and its own ability, so saving an edit cannot publish
     * content as a side effect.
     */
    public function status(Request $request, Organ $organ): RedirectResponse
    {
        Gate::authorize('publish', $organ);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrganStatus::class)],
        ]);

        $status = OrganStatus::from($validated['status']);

        $this->anatomy->setOrganStatus($organ, $status);

        return back()->with('success', __(
            $status === OrganStatus::Published ? 'admin.flash.organ.published' : 'admin.flash.organ.unpublished',
            ['name' => $organ->translated('name')],
        ));
    }

    public function destroy(Organ $organ): RedirectResponse
    {
        Gate::authorize('delete', $organ);

        $name = $organ->translated('name');

        $this->anatomy->deleteOrgan($organ);

        return redirect()
            ->route('admin.organs.index')
            ->with('success', __('admin.flash.organ.deleted', ['name' => $name]));
    }

    /**
     * The picker values the edit form needs.
     *
     * Body systems come from AdminLookupService rather than AnatomyService:
     * they are a form option list, not anatomy content.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'bodySystems' => $this->lookups->bodySystemOptions(App::getLocale()),
            'modelFormats' => ModelFormat::values(),
            'statuses' => OrganStatus::values(),
        ];
    }
}
