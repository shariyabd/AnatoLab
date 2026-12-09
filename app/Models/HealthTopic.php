<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\HealthTopicType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

/**
 * A health topic (function, nutrition, warning signs, …) of one body system,
 * organ or structure (handover 36).
 *
 * `subject_type` is a short name, not a class: content_translations keys by
 * class name, and a global morph map would silently rename those rows. The
 * topic therefore resolves its own subject — `subject()` is the morph-like
 * resolver, `scopeForSubject()` the query side of it.
 *
 * @property int $id
 * @property string $subject_type body_system|organ|structure
 * @property int $subject_id
 * @property HealthTopicType $topic
 * @property int $position
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, HealthStatement> $statements
 */
class HealthTopic extends Model
{
    /** @use HasFactory<\Database\Factories\HealthTopicFactory> */
    use HasFactory;

    public const SUBJECT_BODY_SYSTEM = 'body_system';

    public const SUBJECT_ORGAN = 'organ';

    public const SUBJECT_STRUCTURE = 'structure';

    /**
     * @var array<string, class-string<Model>>
     */
    public const SUBJECT_CLASSES = [
        self::SUBJECT_BODY_SYSTEM => BodySystem::class,
        self::SUBJECT_ORGAN => Organ::class,
        self::SUBJECT_STRUCTURE => AnatomicalStructure::class,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'subject_type',
        'subject_id',
        'topic',
        'position',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subject_id' => 'integer',
            'topic' => HealthTopicType::class,
            'position' => 'integer',
        ];
    }

    /**
     * @return HasMany<HealthStatement, $this>
     */
    public function statements(): HasMany
    {
        return $this->hasMany(HealthStatement::class);
    }

    /**
     * The body system, organ or structure this topic is about, or null when
     * the row it names no longer exists.
     */
    public function subject(): BodySystem|Organ|AnatomicalStructure|null
    {
        $class = self::SUBJECT_CLASSES[$this->subject_type] ?? null;

        if ($class === null) {
            return null;
        }

        /** @var BodySystem|Organ|AnatomicalStructure|null $subject */
        $subject = $class::query()->find($this->subject_id);

        return $subject;
    }

    /**
     * The `subject_type` value for a model.
     */
    public static function subjectTypeFor(Model $subject): string
    {
        $type = array_search($subject::class, self::SUBJECT_CLASSES, strict: true);

        if (! is_string($type)) {
            throw new InvalidArgumentException(sprintf('[%s] cannot carry health topics.', $subject::class));
        }

        return $type;
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeForSubject(Builder $query, Model $subject): Builder
    {
        return $query
            ->where('subject_type', self::subjectTypeFor($subject))
            ->where('subject_id', $subject->getKey());
    }
}
