<?php

declare(strict_types=1);

namespace App\Services\Health;

use App\Enums\HealthTopicType;
use App\Enums\ReviewStatus;
use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
use App\Models\HealthSource;
use App\Models\HealthStatement;
use App\Models\HealthTopic;
use App\Models\Organ;
use App\Models\RedFlag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The admin side of health content (handover 36): listings for the review
 * queue, the source register and red flags, and edits.
 *
 * Edits never approve anything. Changing an approved (or in-review) item
 * returns it to `draft`; an approved statement's `content_version` goes up by
 * one, so the next approval is visibly of a new version.
 */
final class HealthEditorService
{
    private const PER_PAGE = 25;

    /**
     * @return LengthAwarePaginator<int, HealthStatement>
     */
    public function paginateStatements(?ReviewStatus $status, ?Organ $organ, ?HealthTopicType $topic): LengthAwarePaginator
    {
        return HealthStatement::query()
            ->when($status !== null, static fn (Builder $q): Builder => $q->where('review_status', $status?->value))
            ->when($topic !== null || $organ !== null, static fn (Builder $q): Builder => $q->whereHas('topic', static function (Builder $t) use ($topic, $organ): void {
                if ($topic !== null) {
                    $t->where('topic', $topic->value);
                }

                if ($organ !== null) {
                    $t->where(static function (Builder $subject) use ($organ): void {
                        $subject->where(static fn (Builder $o): Builder => $o
                            ->where('subject_type', HealthTopic::SUBJECT_ORGAN)
                            ->where('subject_id', $organ->id))
                            ->orWhere(static fn (Builder $s): Builder => $s
                                ->where('subject_type', HealthTopic::SUBJECT_STRUCTURE)
                                ->whereIn('subject_id', AnatomicalStructure::query()->where('organ_id', $organ->id)->select('id')));
                    });
                }
            }))
            ->with(['topic', 'source', 'reviewer'])
            ->orderBy('updated_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * Display names for the subjects of the given topics, keyed
     * `<subject_type>:<subject_id>`. One query per subject type.
     *
     * @param  iterable<HealthTopic>  $topics
     * @return array<string, string>
     */
    public function subjectNames(iterable $topics): array
    {
        $ids = [];

        foreach ($topics as $topic) {
            $ids[$topic->subject_type][] = $topic->subject_id;
        }

        $names = [];

        foreach ($ids as $type => $subjectIds) {
            $class = HealthTopic::SUBJECT_CLASSES[$type] ?? null;

            if ($class === null) {
                continue;
            }

            /** @var Collection<int, Model> $subjects */
            $subjects = $class::query()->whereIn('id', array_unique($subjectIds))->get(['id', 'name']);

            foreach ($subjects as $subject) {
                $names[$type.':'.$subject->getKey()] = (string) $subject->getAttribute('name');
            }
        }

        return $names;
    }

    /**
     * @param  array<string, mixed>  $attributes  validated statement fields
     */
    public function updateStatement(HealthStatement $statement, array $attributes, ?string $bodyBn): HealthStatement
    {
        $statement->fill($attributes);

        // null = "not sent, leave alone"; '' = "clear the translation".
        $bnChanged = $bodyBn !== null
            && self::blankToNull($bodyBn) !== self::blankToNull($this->storedTranslation($statement, 'body'));

        if (! $statement->isDirty() && ! $bnChanged) {
            return $statement;
        }

        if ($statement->review_status === ReviewStatus::Approved) {
            $statement->content_version += 1;
            $statement->review_status = ReviewStatus::Draft;
        } elseif ($statement->review_status === ReviewStatus::InReview) {
            $statement->review_status = ReviewStatus::Draft;
        }

        $statement->save();

        if ($bnChanged) {
            $statement->setTranslation('bn', 'body', self::blankToNull($bodyBn));
            // Translation rows do not fire the statement's own events; touch
            // so the cache observer sees the change.
            $statement->touch();
        }

        return $statement;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, string|null>  $translationsBn  label/description/action_text
     */
    public function updateRedFlag(RedFlag $flag, array $attributes, array $translationsBn): RedFlag
    {
        $flag->fill($attributes);

        $changedBn = [];

        foreach ($translationsBn as $field => $value) {
            if ($value !== null && self::blankToNull($value) !== self::blankToNull($this->storedTranslation($flag, $field))) {
                $changedBn[$field] = self::blankToNull($value);
            }
        }

        if (! $flag->isDirty() && $changedBn === []) {
            return $flag;
        }

        if (in_array($flag->review_status, [ReviewStatus::Approved, ReviewStatus::InReview], strict: true)) {
            $flag->review_status = ReviewStatus::Draft;
        }

        $flag->save();

        if ($changedBn !== []) {
            $flag->setTranslations('bn', $changedBn);
            $flag->touch();
        }

        return $flag;
    }

    /**
     * @return LengthAwarePaginator<int, RedFlag>
     */
    public function paginateRedFlags(): LengthAwarePaginator
    {
        return RedFlag::query()
            ->with(['source', 'bodySystem'])
            ->orderBy('position')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);
    }

    /**
     * @return LengthAwarePaginator<int, HealthSource>
     */
    public function paginateSources(): LengthAwarePaginator
    {
        return HealthSource::query()
            ->withCount(['statements', 'redFlags'])
            ->orderBy('trust_tier')
            ->orderBy('title')
            ->paginate(self::PER_PAGE);
    }

    /**
     * Every source, for pickers.
     *
     * @return list<array{id: string, label: string}>
     */
    public function sourceOptions(): array
    {
        return HealthSource::query()
            ->orderBy('publisher')
            ->orderBy('title')
            ->get(['id', 'title', 'publisher'])
            ->map(static fn (HealthSource $s): array => ['id' => (string) $s->id, 'label' => "{$s->publisher} — {$s->title}"])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function saveSource(HealthSource $source, array $attributes): HealthSource
    {
        $source->fill($attributes)->save();

        return $source;
    }

    public function findOrgan(?int $id): ?Organ
    {
        return $id === null ? null : Organ::query()->find($id);
    }

    /**
     * @return list<array{id: string, label: string}>
     */
    public function bodySystemOptions(): array
    {
        return BodySystem::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(static fn (BodySystem $s): array => ['id' => (string) $s->id, 'label' => $s->name])
            ->values()
            ->all();
    }

    /**
     * The stored Bangla value of each field, '' when untranslated — what an
     * editor's Bangla inputs start from.
     *
     * @param  list<string>  $fields
     * @return array<string, string>
     */
    public function bnValues(HealthStatement|RedFlag $model, array $fields): array
    {
        $values = [];

        foreach ($fields as $field) {
            $values[$field] = $this->storedTranslation($model, $field) ?? '';
        }

        return $values;
    }

    private static function blankToNull(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : $value;
    }

    private function storedTranslation(HealthStatement|RedFlag $model, string $field): ?string
    {
        /** @var string|null $value */
        $value = $model->translations()->where('locale', 'bn')->where('field', $field)->value('value');

        return $value;
    }
}
