<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Health;

use App\Enums\HealthAgeBand;
use App\Enums\HealthTopicType;
use App\Enums\NutritionRole;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Health\ReviewHealthStatementRequest;
use App\Http\Requests\Admin\Health\UpdateHealthStatementRequest;
use App\Http\Resources\Admin\Health\AdminHealthStatementResource;
use App\Models\HealthStatement;
use App\Models\User;
use App\Services\Admin\AdminLookupService;
use App\Services\Health\HealthEditorService;
use App\Services\Health\HealthReviewService;
use App\Services\Health\InvalidReviewTransition;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The health statement review queue (handover 36).
 *
 * Statements are never created here: they arrive from sourced data files
 * (HealthContentSeeder). This screen edits, submits, approves, rejects and
 * retires them. Approval is the human control final PRD program §2 rule 8
 * requires, and it has its own policy ability.
 */
final class HealthStatementAdminController extends Controller
{
    public function __construct(
        private readonly HealthEditorService $editor,
        private readonly HealthReviewService $review,
        private readonly AdminLookupService $lookups,
        private readonly HealthAdminText $text,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', HealthStatement::class);

        $validated = $request->validate([
            'status' => ['sometimes', 'nullable', Rule::enum(ReviewStatus::class)],
            'organ' => ['sometimes', 'nullable', 'integer', Rule::exists('organs', 'id')],
            'topic' => ['sometimes', 'nullable', Rule::enum(HealthTopicType::class)],
        ]);

        $status = is_string($validated['status'] ?? null) ? ReviewStatus::from($validated['status']) : null;
        $topic = is_string($validated['topic'] ?? null) ? HealthTopicType::from($validated['topic']) : null;
        $organ = $this->editor->findOrgan(isset($validated['organ']) ? (int) $validated['organ'] : null);

        $statements = $this->editor->paginateStatements($status, $organ, $topic);

        return Inertia::render('Admin/Health/Statements/Index', [
            'statements' => AdminHealthStatementResource::collection($statements),
            'subjects' => $this->editor->subjectNames($statements->getCollection()->pluck('topic')),
            'filters' => [
                'status' => $status?->value,
                'organ' => $organ === null ? null : (string) $organ->id,
                'topic' => $topic?->value,
            ],
            'options' => $this->filterOptions(),
        ]);
    }

    public function show(HealthStatement $statement): Response
    {
        Gate::authorize('view', $statement);

        return $this->editorPage($statement);
    }

    public function edit(HealthStatement $statement): Response
    {
        Gate::authorize('update', $statement);

        return $this->editorPage($statement);
    }

    public function update(UpdateHealthStatementRequest $request, HealthStatement $statement): RedirectResponse
    {
        if ($statement->review_status === ReviewStatus::Retired) {
            throw ValidationException::withMessages(['body' => $this->text->get('errors.retired')]);
        }

        $this->editor->updateStatement($statement, $request->statementAttributes(), $request->bodyBn());

        return back()->with('success', $this->text->get('flash.saved'));
    }

    public function submit(Request $request, HealthStatement $statement): RedirectResponse
    {
        Gate::authorize('submit', $statement);

        return $this->transition(fn (User $user) => $this->review->submit($statement, $user), $request, 'flash.submitted');
    }

    public function approve(ReviewHealthStatementRequest $request, HealthStatement $statement): RedirectResponse
    {
        return $this->transition(fn (User $user) => $this->review->approve($statement, $user, $request->notes()), $request, 'flash.approved');
    }

    public function reject(ReviewHealthStatementRequest $request, HealthStatement $statement): RedirectResponse
    {
        return $this->transition(fn (User $user) => $this->review->reject($statement, $user, $request->notes()), $request, 'flash.rejected');
    }

    public function retire(Request $request, HealthStatement $statement): RedirectResponse
    {
        Gate::authorize('retire', $statement);

        return $this->transition(fn (User $user) => $this->review->retire($statement, $user), $request, 'flash.retired');
    }

    /**
     * @param  Closure(User): void  $move
     */
    private function transition(Closure $move, Request $request, string $flash): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        try {
            $move($user);
        } catch (InvalidReviewTransition) {
            throw ValidationException::withMessages(['status' => $this->text->get('errors.transition')]);
        }

        return back()->with('success', $this->text->get($flash));
    }

    private function editorPage(HealthStatement $statement): Response
    {
        $statement->loadMissing(['topic', 'source', 'reviewer']);

        return Inertia::render('Admin/Health/Statements/Edit', [
            'statement' => (new AdminHealthStatementResource($statement))->resolve(),
            'bodyBn' => $this->editor->bnValues($statement, ['body'])['body'],
            'subjects' => $this->editor->subjectNames([$statement->topic]),
            'options' => [
                ...$this->filterOptions(),
                'ageBands' => self::enumOptions(HealthAgeBand::cases()),
                'nutritionRoles' => self::enumOptions(NutritionRole::cases()),
                'sources' => $this->editor->sourceOptions(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filterOptions(): array
    {
        return [
            'organs' => $this->lookups->organOptions(App::getLocale()),
            'statuses' => self::enumOptions(ReviewStatus::cases()),
            'topics' => self::enumOptions(HealthTopicType::cases()),
        ];
    }

    /**
     * @param  list<HealthAgeBand|HealthTopicType|NutritionRole|ReviewStatus>  $cases
     * @return list<array{value: string, label: string}>
     */
    private static function enumOptions(array $cases): array
    {
        return array_map(static fn (HealthAgeBand|HealthTopicType|NutritionRole|ReviewStatus $case): array => [
            'value' => $case->value,
            'label' => $case->label(),
        ], $cases);
    }
}
