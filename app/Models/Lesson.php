<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DifficultyPreference;
use App\Enums\LessonStatus;
use App\Models\Concerns\HasTranslations;
use App\Observers\LessonObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One structured lesson about one organ (PRD §8).
 *
 * State only. Reading, caching and progress belong to the lesson service layer
 * (docs/engineering.md §3). The class deliberately does not spell out the
 * service namespace anywhere, not even in prose: /boundary-audit greps
 * app/Models for it to catch a model that really does depend on a service, and
 * a mention here would be a permanent false positive.
 *
 * The observer is attached by attribute rather than in AppServiceProvider so
 * this lane registers its cache invalidation without editing a file Handover
 * 01 owns (docs/feature-plan.md §7.3).
 *
 * @property int $id
 * @property int $organ_id
 * @property int|null $classroom_id null = a public curriculum lesson (handover 44)
 * @property int|null $author_id
 * @property string $slug
 * @property string $title
 * @property string|null $description
 * @property string $objective
 * @property DifficultyPreference $difficulty
 * @property int $estimated_minutes
 * @property array<string, mixed> $content
 * @property LessonStatus $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Organ $organ
 * @property-read Classroom|null $classroom
 * @property-read User|null $author
 * @property-read \Illuminate\Database\Eloquent\Collection<int, LessonProgress> $progress
 */
#[ObservedBy(LessonObserver::class)]
class Lesson extends Model
{
    /** @use HasFactory<\Database\Factories\LessonFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'organ_id',
        'slug',
        'title',
        'description',
        'objective',
        'difficulty',
        'estimated_minutes',
        'content',
        'status',
    ];

    /**
     * Every lesson URL and every cache key is the slug; the integer id appears
     * only in `lesson_progress.lesson_id` (matching Organ).
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Columns with a Bangla (or other locale) copy in content_translations
     * (handover 19, contract C3).
     *
     * `content` is read through App\Support\I18n\LocalizedJson, so only prose is taken from a translation and step types, references and structure slugs stay English.
     *
     * @return list<string>
     */
    public function translatable(): array
    {
        return ['title', 'description', 'objective', 'content'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'content' => 'array',
            'difficulty' => DifficultyPreference::class,
            'estimated_minutes' => 'integer',
            'status' => LessonStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Organ, $this>
     */
    public function organ(): BelongsTo
    {
        return $this->belongsTo(Organ::class);
    }

    /**
     * Every student's progress through this lesson.
     *
     * Named `progress` rather than `lessonProgress` because the model is
     * already scoped by the class it hangs off. Handover 10 reads this
     * relation; nothing outside this lane writes it.
     *
     * @return HasMany<LessonProgress, $this>
     */
    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopePublished(Builder $query): Builder
    {
        // Handover 44: a class lesson is never part of the public library,
        // search, recommendations or counts. Class members reach it through
        // scopeVisibleTo(). A no-op for every lesson that existed before.
        return $query->where('status', LessonStatus::Published)
            ->whereNull($query->qualifyColumn('classroom_id'));
    }

    /**
     * The class this lesson belongs to; null for a public curriculum lesson
     * (handover 44).
     *
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Lessons this account may read: every public lesson, plus the lessons
     * of the active classes they teach or belong to. An admin sees all.
     *
     * Status is not considered here; combine with a status filter as needed.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        $column = $query->qualifyColumn('classroom_id');

        return $query->where(static fn (Builder $visible): Builder => $visible
            ->whereNull($column)
            ->orWhereIn($column, Classroom::query()
                ->active()
                ->where('teacher_id', $user->getKey())
                ->select('id'))
            ->orWhereIn($column, ClassroomMember::query()
                ->where('user_id', $user->getKey())
                ->whereIn('classroom_id', Classroom::query()->active()->select('id'))
                ->select('classroom_id')));
    }
}
