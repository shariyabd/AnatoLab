<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DifficultyPreference;
use App\Enums\EducationLevel;
use App\Enums\LearningMode;
use App\Enums\NarratorPersona;
use App\Enums\UserRole;
use App\Support\I18n\Locale;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A learner or an administrator.
 *
 * State only — no business rules (docs/engineering.md §3). Levelling, mastery,
 * and recommendations belong to Handover 10's services; this class knows what
 * a user *is*, not what happens to them.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property string $password
 * @property UserRole $role
 * @property EducationLevel $education_level
 * @property DifficultyPreference $difficulty_preference
 * @property int $xp
 * @property int $level
 * @property Locale|null $locale chosen interface language; null = never chosen (handover 19 C3)
 * @property string|null $region ISO 3166-1 alpha-2, for region-specific health content (handover 36)
 * @property LearningMode|null $learning_mode explicit learning mode; null = follow education_level (handover 24)
 * @property NarratorPersona|null $narrator on-screen guide persona; null = none (handover 24)
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Classroom> $classroomsTaught
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ClassroomMember> $classroomMemberships
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Classroom> $classrooms
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * `role` is deliberately absent: mass-assigning it would let a crafted
     * registration payload create an administrator. Promotion is an explicit
     * assignment in admin code, never a fillable attribute.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'education_level',
        'difficulty_preference',
        'region',
        'learning_mode',
        'narrator',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'education_level' => EducationLevel::class,
            'difficulty_preference' => DifficultyPreference::class,
            'xp' => 'integer',
            'level' => 'integer',
            'locale' => Locale::class,
            'learning_mode' => LearningMode::class,
            'narrator' => NarratorPersona::class,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Handover 44. True only for the teacher role; admins pass teacher gates
     * through the policies, not through this.
     */
    public function isTeacher(): bool
    {
        return $this->role === UserRole::Teacher;
    }

    /**
     * Classes this account owns as their teacher.
     *
     * @return HasMany<Classroom, $this>
     */
    public function classroomsTaught(): HasMany
    {
        return $this->hasMany(Classroom::class, 'teacher_id');
    }

    /**
     * @return HasMany<ClassroomMember, $this>
     */
    public function classroomMemberships(): HasMany
    {
        return $this->hasMany(ClassroomMember::class);
    }

    /**
     * Classes this account has joined (as a student or co-teacher).
     *
     * @return BelongsToMany<Classroom, $this>
     */
    public function classrooms(): BelongsToMany
    {
        return $this->belongsToMany(Classroom::class, 'classroom_members')
            ->withPivot(['role', 'joined_at']);
    }
}
