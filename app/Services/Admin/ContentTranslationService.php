<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\AnatomicalStructure;
use App\Models\ContentTranslation;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Services\Anatomy\AnatomyService;
use App\Services\Lessons\LessonService;
use App\Support\I18n\Locale;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use InvalidArgumentException;

/**
 * The admin editor's Bangla tab (handover 19, lane C4).
 *
 * English stays the source: it lives in the base columns and the edit forms
 * write it as before. This service reads and writes the *translation* of a
 * record's main text fields through HasTranslations::setTranslation(), so the
 * admin can see and fix what a Bangla reader gets without a reseed.
 *
 * Only plain text fields are editable here. JSON fields (organ key facts,
 * lesson steps) keep being translated by the content seeders — a textarea of
 * JSON would turn one missing quote into a broken lesson.
 *
 * A blank value removes the translation, so the reader falls back to the
 * English base column rather than seeing an empty string.
 *
 * Translation writes fire no model observers (A5 contract), so the caches the
 * student pages read are cleared here.
 *
 * Takes the locale explicitly and never reads the request (invariant 1).
 */
final class ContentTranslationService
{
    /**
     * The editable fields per model, with the longest value each accepts.
     * The FormRequests build their rules from this list, so the form, the
     * validation and the write can never disagree about which fields exist.
     *
     * @var array<class-string, array<string, array{max: int, multiline: bool}>>
     */
    public const FIELDS = [
        Organ::class => [
            'name' => ['max' => 255, 'multiline' => false],
            'tagline' => ['max' => 255, 'multiline' => false],
            'description' => ['max' => 5000, 'multiline' => true],
            'did_you_know' => ['max' => 5000, 'multiline' => true],
            'medical_importance' => ['max' => 5000, 'multiline' => true],
        ],
        AnatomicalStructure::class => [
            'name' => ['max' => 255, 'multiline' => false],
            'description' => ['max' => 5000, 'multiline' => true],
            'function' => ['max' => 5000, 'multiline' => true],
            'location' => ['max' => 255, 'multiline' => false],
        ],
        Lesson::class => [
            'title' => ['max' => 255, 'multiline' => false],
            'objective' => ['max' => 2000, 'multiline' => true],
            'description' => ['max' => 2000, 'multiline' => true],
        ],
        Question::class => [
            'question' => ['max' => 2000, 'multiline' => true],
            'explanation' => ['max' => 5000, 'multiline' => true],
        ],
    ];

    /** The longest option label a question_options row holds. */
    public const OPTION_MAX = 500;

    public function __construct(
        private readonly AnatomyService $anatomy,
        private readonly LessonService $lessons,
    ) {}

    /**
     * The locales an admin may edit here: every one except the base.
     *
     * @return list<string>
     */
    public static function editableLocales(): array
    {
        return array_values(array_filter(
            Locale::values(),
            static fn (string $locale): bool => $locale !== Locale::default()->value,
        ));
    }

    /**
     * The Bangla tab's payload for one record — or for a new one, when
     * `$model` is null and every value is blank.
     *
     * @param  class-string<Organ|AnatomicalStructure|Lesson|Question>  $type
     * @return array{locale: string, fields: list<array{field: string, source: string|null, value: string, max: int, multiline: bool}>, options?: list<array{value: string, source: string, label: string}>}
     */
    public function editorPayload(string $type, Organ|AnatomicalStructure|Lesson|Question|null $model, string $locale): array
    {
        $this->assertEditable($locale);

        $values = $model === null ? [] : $this->storedValues($model, $locale);
        $fields = [];

        foreach (self::fieldsFor($type) as $field => $spec) {
            $source = $model?->getAttribute($field);

            $fields[] = [
                'field' => $field,
                'source' => is_string($source) && $source !== '' ? $source : null,
                'value' => $values[$field] ?? '',
                'max' => $spec['max'],
                'multiline' => $spec['multiline'],
            ];
        }

        $payload = ['locale' => $locale, 'fields' => $fields];

        if ($type === Question::class) {
            $payload['options'] = $model instanceof Question ? $this->optionPayload($model, $locale) : [];
        }

        return $payload;
    }

    /**
     * The payload for every editable locale — what an editor page receives.
     *
     * @param  class-string<Organ|AnatomicalStructure|Lesson|Question>  $type
     * @return list<array<string, mixed>>
     */
    public function editorPayloads(string $type, Organ|AnatomicalStructure|Lesson|Question|null $model): array
    {
        return array_map(
            fn (string $locale): array => $this->editorPayload($type, $model, $locale),
            self::editableLocales(),
        );
    }

    /**
     * Save what a form sent for every locale it sent.
     *
     * @param  array<string, array<string, mixed>>  $values  locale => fields
     */
    public function saveAll(Organ|AnatomicalStructure|Lesson|Question $model, array $values): void
    {
        foreach ($values as $locale => $fields) {
            $this->save($model, $locale, $fields);
        }
    }

    /**
     * Stored translations for many structures at once, keyed by structure id —
     * the authoring page lists every structure of an organ, so this is one
     * query rather than one per row.
     *
     * @param  Collection<int, AnatomicalStructure>  $structures
     * @return array<string, array{locale: string, fields: list<array{field: string, source: string|null, value: string, max: int, multiline: bool}>}>
     */
    public function structurePayloads(Collection $structures, string $locale): array
    {
        $this->assertEditable($locale);

        $structures->load([
            'translations' => static fn (Relation $relation) => $relation->where('locale', $locale),
        ]);

        $payloads = [];

        foreach ($structures as $structure) {
            /** @var array{locale: string, fields: list<array{field: string, source: string|null, value: string, max: int, multiline: bool}>} $payload */
            $payload = $this->editorPayload(AnatomicalStructure::class, $structure, $locale);
            $payloads[(string) $structure->getKey()] = $payload;
        }

        return $payloads;
    }

    /**
     * Write the translated fields an admin submitted. Fields the model does
     * not list are ignored; blank ones delete the translation.
     *
     * For a question, `options` maps an option's stable `value` key to its
     * translated label. Keyed by value, not id, because saving a question
     * recreates its option rows (AssessmentService::replaceOptions) and the
     * ids change on every save while the keys do not.
     *
     * @param  array<string, mixed>  $values
     */
    public function save(Organ|AnatomicalStructure|Lesson|Question $model, string $locale, array $values): void
    {
        $this->assertEditable($locale);

        foreach (array_keys(self::fieldsFor($model::class)) as $field) {
            if (! array_key_exists($field, $values)) {
                continue;
            }

            $this->write($model, $locale, $field, $values[$field]);
        }

        if ($model instanceof Question) {
            $this->saveOptions($model, $locale, $values['options'] ?? null);
        }

        $this->forgetCaches($model);
    }

    /**
     * @return array<string, array{max: int, multiline: bool}>
     */
    public static function fieldsFor(string $type): array
    {
        return self::FIELDS[$type] ?? throw new InvalidArgumentException("[{$type}] has no editable translations.");
    }

    /**
     * @return array<string, string> field => stored translation (no fallback)
     */
    private function storedValues(Organ|AnatomicalStructure|Lesson|Question $model, string $locale): array
    {
        $rows = $model->relationLoaded('translations')
            ? $model->getRelation('translations')
            : $model->translations()->where('locale', $locale)->get();

        $values = [];

        /** @var ContentTranslation $row */
        foreach ($rows as $row) {
            if ($row->locale === $locale && is_string($row->value)) {
                $values[$row->field] = $row->value;
            }
        }

        return $values;
    }

    /**
     * @return list<array{value: string, source: string, label: string}>
     */
    private function optionPayload(Question $question, string $locale): array
    {
        $options = $question->options()
            ->with(['translations' => static fn (Relation $relation) => $relation->where('locale', $locale)])
            ->orderBy('id')
            ->get();

        return $options
            ->map(function (QuestionOption $option) use ($locale): array {
                $stored = $this->storedOptionLabel($option, $locale);

                return [
                    'value' => $option->value,
                    'source' => $option->label,
                    'label' => $stored ?? '',
                ];
            })
            ->values()
            ->all();
    }

    private function storedOptionLabel(QuestionOption $option, string $locale): ?string
    {
        /** @var Collection<int, ContentTranslation> $rows */
        $rows = $option->getRelation('translations');

        $row = $rows->first(static fn (ContentTranslation $row): bool => $row->locale === $locale && $row->field === 'label');

        return $row?->value;
    }

    private function saveOptions(Question $question, string $locale, mixed $labels): void
    {
        // Options recreated by a save leave their old translation rows behind;
        // they point at ids that no longer exist and would never be read.
        ContentTranslation::query()
            ->where('translatable_type', (new QuestionOption)->getMorphClass())
            ->whereNotIn('translatable_id', QuestionOption::query()->select('id'))
            ->delete();

        if (! is_array($labels)) {
            return;
        }

        $options = $question->options()->get();

        foreach ($options as $option) {
            if (array_key_exists($option->value, $labels)) {
                $this->write($option, $locale, 'label', $labels[$option->value]);
            }
        }
    }

    private function write(Organ|AnatomicalStructure|Lesson|Question|QuestionOption $model, string $locale, string $field, mixed $value): void
    {
        $text = is_string($value) ? trim($value) : '';

        if ($text === '') {
            $model->translations()->where('locale', $locale)->where('field', $field)->delete();

            if ($model->relationLoaded('translations')) {
                /** @var Collection<int, ContentTranslation> $loaded */
                $loaded = $model->getRelation('translations');
                $model->setRelation('translations', $loaded
                    ->reject(static fn (ContentTranslation $row): bool => $row->locale === $locale && $row->field === $field)
                    ->values());
            }

            return;
        }

        $model->setTranslation($locale, $field, $text);
    }

    private function forgetCaches(Organ|AnatomicalStructure|Lesson|Question $model): void
    {
        match (true) {
            $model instanceof Organ => $this->anatomy->forgetOrganContent($model),
            $model instanceof AnatomicalStructure => $this->anatomy->forgetStructure($model),
            $model instanceof Lesson => $this->lessons->forgetLesson($model),
            // Questions are read uncached by the quiz and exam services.
            default => null,
        };
    }

    private function assertEditable(string $locale): void
    {
        if (! in_array($locale, self::editableLocales(), true)) {
            throw new InvalidArgumentException("[{$locale}] is not a translation locale; English is edited in the base columns.");
        }
    }
}
