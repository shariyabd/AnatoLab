<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Health;

use App\Enums\HealthSourceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Health\SaveHealthSourceRequest;
use App\Http\Resources\Admin\Health\AdminHealthSourceResource;
use App\Models\HealthSource;
use App\Services\Health\HealthEditorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The health source register (handover 36). Every statement and red flag
 * cites one of these; a source cannot be deleted while it is cited.
 */
final class HealthSourceAdminController extends Controller
{
    public function __construct(
        private readonly HealthEditorService $editor,
        private readonly HealthAdminText $text,
    ) {}

    public function index(): Response
    {
        Gate::authorize('viewAny', HealthSource::class);

        return Inertia::render('Admin/Health/Sources/Index', [
            'sources' => AdminHealthSourceResource::collection($this->editor->paginateSources()),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', HealthSource::class);

        return Inertia::render('Admin/Health/Sources/Edit', [
            'source' => null,
            'options' => $this->options(),
        ]);
    }

    public function store(SaveHealthSourceRequest $request): RedirectResponse
    {
        $source = $this->editor->saveSource(new HealthSource, $request->validated());

        return redirect()
            ->route('admin.health.sources.edit', $source)
            ->with('success', $this->text->get('flash.saved'));
    }

    public function edit(HealthSource $source): Response
    {
        Gate::authorize('update', $source);

        return Inertia::render('Admin/Health/Sources/Edit', [
            'source' => (new AdminHealthSourceResource($source))->resolve(),
            'options' => $this->options(),
        ]);
    }

    public function update(SaveHealthSourceRequest $request, HealthSource $source): RedirectResponse
    {
        $this->editor->saveSource($source, $request->validated());

        return back()->with('success', $this->text->get('flash.saved'));
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'sourceTypes' => array_map(static fn (HealthSourceType $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
            ], HealthSourceType::cases()),
            'trustTiers' => HealthSource::TRUST_TIERS,
        ];
    }
}
