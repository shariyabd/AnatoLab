<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One teacher's class (handover 44).
 *
 * State only. Joining, archiving and rotating the code belong to
 * ClassroomService; who may do what belongs to ClassroomPolicy.
 *
 * URLs address a class by `uuid`, never by the integer id, so a class URL
 * reveals nothing about how many classes exist.
 *
 * @property int $id
 * @property string $uuid
 * @property int $teacher_id
 * @property string $name
 * @property string|null $description
 * @property string $join_code
 * @property bool $join_enabled
 * @property \Illuminate\Support\Carbon|null $archived_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read User $teacher
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ClassroomMember> $members
 * @property-read \Illuminate\Database\Eloquent\Collection<int, User> $users
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Lesson> $lessons
 */
class Classroom extends Model
{
    /** @use HasFactory<\Database\Factories\ClassroomFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * `teacher_id` and `join_code` are absent: ownership comes from the
     * authenticated teacher and the code from JoinCodeGenerator, never from
     * request input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'join_enabled',
    ];

    /**
     * The join code is a shared secret; it reaches the client only through
     * the teacher's own Resource.
     *
     * @var list<string>
     */
    protected $hidden = [
        'join_code',
    ];

    /**
     * HasUuids fills `uuid`, not the integer primary key.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'join_enabled' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * @return HasMany<ClassroomMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(ClassroomMember::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'classroom_members')
            ->withPivot(['role', 'joined_at']);
    }

    /**
     * @return HasMany<Lesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull($query->qualifyColumn('archived_at'));
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }
}
