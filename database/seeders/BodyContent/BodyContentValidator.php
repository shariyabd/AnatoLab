<?php

declare(strict_types=1);

namespace Database\Seeders\BodyContent;

use App\Enums\CommunicationChannel;
use App\Enums\ConditionCategory;
use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;
use App\Enums\PathologyPreset;
use App\Enums\QuestionType;
use RuntimeException;

/**
 * Checks one organ's `data/body/<slug>/{en,bn}.php` against the format in
 * database/seeders/data/body/README.md before anything is written.
 *
 * Every problem in a file is collected and reported together, so a content
 * lane fixes a file in one pass instead of one error per `db:seed`. A file
 * that fails is never half-seeded: BodyContentSeeder validates first and
 * writes second.
 *
 * Pure — no database. What can only be checked against rows (an existing
 * organ's structure slugs, an English question stem) is checked by the seeder
 * at write time.
 */
final class BodyContentValidator
{
    public const NARRATION_MIN_WORDS = 80;

    public const NARRATION_MAX_WORDS = 140;

    /** @var array<string, array{0: int, 1: int}> */
    public const STORY_LIST_LIMITS = [
        'needs' => [4, 6],
        'harms' => [4, 6],
        'communication' => [3, 6],
        'daily_numbers' => [0, 6],
    ];

    public const CONDITIONS_MIN = 2;

    public const CONDITIONS_MAX = 4;

    public const QUESTIONS_MIN = 10;

    public const LESSONS_MIN = 1;

    public const LESSONS_MAX = 2;

    public const KEY_FACTS_MIN = 4;

    public const KEY_FACTS_MAX = 6;

    /** Top-level keys an English file may carry for a new organ. */
    private const EN_KEYS_NEW = ['organ', 'structures', 'story', 'conditions', 'lessons', 'questions'];

    /** …and for one of the nine organs AnatomySeeder already publishes. */
    private const EN_KEYS_EXISTING = ['story', 'conditions'];

    private const BN_KEYS = ['organ', 'structures', 'story', 'conditions', 'lessons', 'questions', 'missions', 'simulations'];

    private const SLUG = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /** @var list<string> */
    private array $errors = [];

    private function __construct(private readonly string $organ) {}

    /**
     * @param  array<array-key, mixed>|null  $en  null when the directory has no en.php
     * @param  array<array-key, mixed>  $bn
     *
     * @throws RuntimeException listing every problem found
     */
    public static function validate(string $organ, ?array $en, array $bn, bool $existingOrgan): void
    {
        $validator = new self($organ);

        if (preg_match(self::SLUG, $organ) !== 1) {
            $validator->fail('', 'the directory name must be the organ slug (kebab-case)');
        }

        if ($en === null && ! $existingOrgan) {
            $validator->fail('en.php', 'a new organ needs an en.php');
        }

        if ($en !== null) {
            $validator->english($en, $existingOrgan);
        }

        $validator->bangla($bn, $en ?? [], $existingOrgan);

        if ($validator->errors !== []) {
            throw new RuntimeException(
                "Body content for [{$organ}] is invalid (database/seeders/data/body/README.md):\n  - "
                .implode("\n  - ", $validator->errors),
            );
        }
    }

    /**
     * Words in a string, for the narration limit. Whitespace-separated, so it
     * counts Bangla words too.
     */
    public static function wordCount(string $text): int
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);

        return $words === false ? 0 : count($words);
    }

    /*
    |---------------------------------------------------------------------------
    | en.php
    |---------------------------------------------------------------------------
    */

    /**
     * @param  array<array-key, mixed>  $en
     */
    private function english(array $en, bool $existingOrgan): void
    {
        $allowed = $existingOrgan ? self::EN_KEYS_EXISTING : self::EN_KEYS_NEW;

        foreach (array_keys($en) as $key) {
            if (! in_array($key, $allowed, strict: true)) {
                $this->fail("en.{$key}", $existingOrgan
                    ? 'this organ is published by AnatomySeeder; its en.php may only add `story` and `conditions`'
                    : 'unknown key');
            }
        }

        $nodes = [];

        if (! $existingOrgan) {
            $this->organBlock($en['organ'] ?? null);
            $nodes = $this->structures($en['structures'] ?? null);
            $this->lessons($en['lessons'] ?? null);
            $this->questions($en['questions'] ?? null, array_keys($nodes));
        }

        if (array_key_exists('story', $en) || ! $existingOrgan) {
            $this->story($en['story'] ?? null);
        }

        if (array_key_exists('conditions', $en) || ! $existingOrgan) {
            $this->conditions($en['conditions'] ?? null, $existingOrgan ? null : array_values($nodes));
        }
    }

    private function organBlock(mixed $organ): void
    {
        if (! is_array($organ)) {
            $this->fail('en.organ', 'required, an array');

            return;
        }

        foreach (['name', 'system', 'tagline', 'description', 'did_you_know', 'medical_importance'] as $field) {
            $this->requireText($organ, $field, 'en.organ');
        }

        foreach (['scientific_name', 'accent_color'] as $field) {
            if (array_key_exists($field, $organ) && ! is_string($organ[$field])) {
                $this->fail("en.organ.{$field}", 'must be a string when present');
            }
        }

        if (is_string($organ['accent_color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $organ['accent_color']) !== 1) {
            $this->fail('en.organ.accent_color', 'must be a #rrggbb colour');
        }

        $this->list($organ['key_facts'] ?? null, 'en.organ.key_facts', self::KEY_FACTS_MIN, self::KEY_FACTS_MAX,
            function (mixed $fact, string $path): void {
                $this->requireTexts($fact, ['icon', 'label', 'value'], $path);
            });
    }

    /**
     * @return array<string, string> structure slug => node name
     */
    private function structures(mixed $structures): array
    {
        $nodes = [];

        $this->list($structures, 'en.structures', 1, 60, function (mixed $structure, string $path) use (&$nodes): void {
            if (! is_array($structure)) {
                $this->fail($path, 'must be an array');

                return;
            }

            $slug = $structure['slug'] ?? null;

            if (! is_string($slug) || preg_match(self::SLUG, $slug) !== 1) {
                $this->fail("{$path}.slug", 'required, kebab-case');

                return;
            }

            if (isset($nodes[$slug])) {
                $this->fail("{$path}.slug", "duplicate slug [{$slug}]");
            }

            $expected = $this->organ.'__'.$slug;

            if (($structure['node'] ?? null) !== $expected) {
                $this->fail("{$path}.node", "must be [{$expected}] (contract C1 node naming)");
            }

            $nodes[$slug] = $expected;

            foreach (['name', 'description', 'function', 'location'] as $field) {
                $this->requireText($structure, $field, $path);
            }

            if (array_key_exists('taTerm', $structure) && ! is_string($structure['taTerm']) && $structure['taTerm'] !== null) {
                $this->fail("{$path}.taTerm", 'must be a string or null');
            }

            $difficulty = $structure['difficulty'] ?? null;

            if (! is_int($difficulty) || $difficulty < 1 || $difficulty > 3) {
                $this->fail("{$path}.difficulty", 'required, an integer 1–3');
            }

            if (array_key_exists('anchor', $structure) && ! self::isVector($structure['anchor'])) {
                $this->fail("{$path}.anchor", 'must be [x, y, z] in FIT_SIZE space');
            }
        });

        return $nodes;
    }

    private function story(mixed $story): void
    {
        if (! is_array($story)) {
            $this->fail('en.story', 'required, an array');

            return;
        }

        $this->requireText($story, 'how_it_works', 'en.story');
        $this->requireText($story, 'narration', 'en.story');

        if (is_string($story['narration'] ?? null)) {
            $words = self::wordCount($story['narration']);

            if ($words < self::NARRATION_MIN_WORDS || $words > self::NARRATION_MAX_WORDS) {
                $this->fail('en.story.narration', sprintf(
                    'must be %d–%d words (it is %d)',
                    self::NARRATION_MIN_WORDS,
                    self::NARRATION_MAX_WORDS,
                    $words,
                ));
            }
        }

        foreach (['needs', 'harms'] as $field) {
            [$min, $max] = self::STORY_LIST_LIMITS[$field];
            $this->list($story[$field] ?? null, "en.story.{$field}", $min, $max, function (mixed $card, string $path): void {
                $this->requireTexts($card, ['icon', 'title', 'detail'], $path);
            });
        }

        [$min, $max] = self::STORY_LIST_LIMITS['communication'];
        $this->list($story['communication'] ?? null, 'en.story.communication', $min, $max, function (mixed $link, string $path): void {
            $this->requireTexts($link, ['partner', 'message'], $path);

            if (! is_array($link)) {
                return;
            }

            $channel = $link['channel'] ?? null;

            if (! is_string($channel) || CommunicationChannel::tryFrom($channel) === null) {
                $this->fail("{$path}.channel", 'one of '.implode('|', CommunicationChannel::values()));
            }

            $organ = $link['organ'] ?? null;

            if ($organ !== null && (! is_string($organ) || preg_match(self::SLUG, $organ) !== 1)) {
                $this->fail("{$path}.organ", 'an organ slug or null');
            }
        });

        if (array_key_exists('daily_numbers', $story)) {
            [$min, $max] = self::STORY_LIST_LIMITS['daily_numbers'];
            $this->list($story['daily_numbers'], 'en.story.daily_numbers', $min, $max, function (mixed $row, string $path): void {
                $this->requireTexts($row, ['label', 'value'], $path);
            });
        }
    }

    /**
     * @param  list<string>|null  $nodes  the organ's declared nodes, or null when not known here
     */
    private function conditions(mixed $conditions, ?array $nodes): void
    {
        $slugs = [];

        $this->list($conditions, 'en.conditions', self::CONDITIONS_MIN, self::CONDITIONS_MAX,
            function (mixed $condition, string $path) use (&$slugs, $nodes): void {
                if (! is_array($condition)) {
                    $this->fail($path, 'must be an array');

                    return;
                }

                $slug = $condition['slug'] ?? null;

                if (! is_string($slug) || preg_match(self::SLUG, $slug) !== 1) {
                    $this->fail("{$path}.slug", 'required, kebab-case');
                } elseif (in_array($slug, $slugs, strict: true)) {
                    $this->fail("{$path}.slug", "duplicate slug [{$slug}]");
                } else {
                    $slugs[] = $slug;
                }

                $this->requireText($condition, 'name', $path);
                $this->requireText($condition, 'summary', $path);

                $category = $condition['category'] ?? null;

                if (! is_string($category) || ConditionCategory::tryFrom($category) === null) {
                    $this->fail("{$path}.category", 'one of '.implode('|', ConditionCategory::values()));
                }

                $preset = $condition['visual_preset'] ?? null;

                if (! is_string($preset) || PathologyPreset::tryFrom($preset) === null) {
                    $this->fail("{$path}.visual_preset", 'must be a C5 preset key: '.implode(', ', PathologyPreset::values()));
                }

                if (array_key_exists('intensity', $condition)) {
                    $intensity = $condition['intensity'];

                    if ((! is_int($intensity) && ! is_float($intensity)) || $intensity < 0 || $intensity > 1) {
                        $this->fail("{$path}.intensity", 'a number 0–1');
                    }
                }

                $target = $condition['target_structure'] ?? null;

                if ($target !== null) {
                    if (! is_string($target) || ! str_starts_with($target, $this->organ.'__')) {
                        $this->fail("{$path}.target_structure", "a node name [{$this->organ}__<structure>] or null");
                    } elseif ($nodes !== null && ! in_array($target, $nodes, strict: true)) {
                        $this->fail("{$path}.target_structure", "names [{$target}], which is not one of this organ's structures");
                    }
                }

                foreach (['causes', 'signs', 'prevention'] as $field) {
                    $this->list($condition[$field] ?? null, "{$path}.{$field}", 1, 8, function (mixed $line, string $linePath): void {
                        if (! is_string($line) || trim($line) === '') {
                            $this->fail($linePath, 'a non-empty sentence');
                        }
                    });
                }
            });
    }

    private function lessons(mixed $lessons): void
    {
        $this->list($lessons, 'en.lessons', self::LESSONS_MIN, self::LESSONS_MAX, function (mixed $lesson, string $path): void {
            if (! is_array($lesson)) {
                $this->fail($path, 'must be an array');

                return;
            }

            $slug = $lesson['slug'] ?? null;

            if (! is_string($slug) || preg_match(self::SLUG, $slug) !== 1) {
                $this->fail("{$path}.slug", 'required, kebab-case');
            }

            foreach (['title', 'description', 'objective'] as $field) {
                $this->requireText($lesson, $field, $path);
            }

            $difficulty = $lesson['difficulty'] ?? null;

            if (! $difficulty instanceof DifficultyPreference
                && ! (is_string($difficulty) && DifficultyPreference::tryFrom($difficulty) !== null)) {
                $this->fail("{$path}.difficulty", 'a DifficultyPreference');
            }

            $minutes = $lesson['estimated_minutes'] ?? null;

            if (! is_int($minutes) || $minutes < 1 || $minutes > 120) {
                $this->fail("{$path}.estimated_minutes", 'an integer 1–120');
            }

            $this->list($lesson['steps'] ?? null, "{$path}.steps", 3, 12, function (mixed $step, string $stepPath): void {
                if (! is_array($step)) {
                    $this->fail($stepPath, 'must be an array');

                    return;
                }

                $type = $step['type'] ?? null;

                if (! is_string($type) || LessonStepType::tryFrom($type) === null) {
                    $this->fail("{$stepPath}.type", 'a LessonStepType value');

                    return;
                }

                $this->requireText($step, 'title', $stepPath);

                if (! is_array($step['payload'] ?? null)) {
                    $this->fail("{$stepPath}.payload", 'required, an array');

                    return;
                }

                if ($type !== LessonStepType::KnowledgeCheck->value) {
                    return;
                }

                $this->requireTexts($step['payload'], ['prompt', 'reference'], "{$stepPath}.payload");
                $question = $step['question'] ?? null;

                if (! is_array($question)) {
                    $this->fail("{$stepPath}.question", 'a knowledge check needs the MCQ that grades it');

                    return;
                }

                $this->requireText($question, 'explanation', "{$stepPath}.question");
                $this->options($question['options'] ?? null, "{$stepPath}.question.options");
            });
        });
    }

    /**
     * @param  list<string>  $structureSlugs
     */
    private function questions(mixed $questions, array $structureSlugs): void
    {
        $keys = [];

        $this->list($questions, 'en.questions', self::QUESTIONS_MIN, 200,
            function (mixed $question, string $path) use (&$keys, $structureSlugs): void {
                if (! is_array($question)) {
                    $this->fail($path, 'must be an array');

                    return;
                }

                $key = $question['key'] ?? null;

                if (! is_string($key) || trim($key) === '') {
                    $this->fail("{$path}.key", 'required, a stable identifier (bn.php translates by it)');
                } elseif (in_array($key, $keys, strict: true)) {
                    $this->fail("{$path}.key", "duplicate key [{$key}]");
                } else {
                    $keys[] = $key;
                }

                $this->requireText($question, 'question', $path);
                $this->requireText($question, 'explanation', $path);

                $difficulty = $question['difficulty'] ?? null;

                if (! is_int($difficulty) || $difficulty < 1 || $difficulty > 3) {
                    $this->fail("{$path}.difficulty", 'an integer 1–3');
                }

                $type = is_string($question['type'] ?? null) ? QuestionType::tryFrom($question['type']) : null;

                if ($type === QuestionType::Mcq) {
                    $this->options($question['options'] ?? null, "{$path}.options");
                } elseif ($type === QuestionType::Spatial) {
                    if (! in_array($question['answer'] ?? null, $structureSlugs, strict: true)) {
                        $this->fail("{$path}.answer", "must be one of this organ's structure slugs");
                    }
                } elseif ($type === QuestionType::ShortAnswer) {
                    $metadata = is_array($question['metadata'] ?? null) ? $question['metadata'] : [];
                    $this->rubric($metadata['rubric'] ?? null, "{$path}.metadata.rubric");
                } else {
                    $this->fail("{$path}.type", 'one of '.implode('|', QuestionType::values()));
                }
            });
    }

    private function options(mixed $options, string $path): void
    {
        $correct = 0;
        $values = [];

        $this->list($options, $path, 2, 6, function (mixed $option, string $optionPath) use (&$correct, &$values): void {
            $this->requireTexts($option, ['value', 'label'], $optionPath);

            if (! is_array($option)) {
                return;
            }

            if (($option['correct'] ?? false) === true) {
                $correct++;
            }

            if (is_string($option['value'] ?? null)) {
                if (in_array($option['value'], $values, strict: true)) {
                    $this->fail("{$optionPath}.value", 'duplicate option value');
                }

                $values[] = $option['value'];
            }
        });

        if (is_array($options) && $correct !== 1) {
            $this->fail($path, "exactly one option must be `'correct' => true` (found {$correct})");
        }
    }

    private function rubric(mixed $rubric, string $path): void
    {
        if (! is_array($rubric)) {
            $this->fail($path, 'a short answer needs a rubric');

            return;
        }

        $phrases = 0;

        foreach (['accepted', 'required'] as $key) {
            if (! array_key_exists($key, $rubric)) {
                continue;
            }

            if (! is_array($rubric[$key])) {
                $this->fail("{$path}.{$key}", 'a list of phrases');

                continue;
            }

            foreach ($rubric[$key] as $phrase) {
                if (is_string($phrase) && trim($phrase) !== '') {
                    $phrases++;
                } else {
                    $this->fail("{$path}.{$key}", 'phrases must be non-empty strings');
                }
            }
        }

        if ($phrases === 0) {
            $this->fail($path, 'needs at least one accepted or required phrase');
        }
    }

    /*
    |---------------------------------------------------------------------------
    | bn.php
    |---------------------------------------------------------------------------
    */

    /**
     * Translations only, keyed by the English file's identifiers. Structure is
     * checked here; for a new organ the identifiers are checked against en.php,
     * for an existing organ the seeder checks them against the rows.
     *
     * @param  array<array-key, mixed>  $bn
     * @param  array<array-key, mixed>  $en
     */
    private function bangla(array $bn, array $en, bool $existingOrgan): void
    {
        foreach (array_keys($bn) as $key) {
            if (! in_array($key, self::BN_KEYS, strict: true)) {
                $this->fail("bn.{$key}", 'unknown key');
            }
        }

        foreach (['organ', 'story'] as $block) {
            if (array_key_exists($block, $bn) && ! is_array($bn[$block])) {
                $this->fail("bn.{$block}", 'must be an array');
            }
        }

        if (is_array($bn['organ'] ?? null)) {
            $this->onlyKeys($bn['organ'], ['name', 'tagline', 'description', 'key_facts', 'did_you_know', 'medical_importance'], 'bn.organ');
        }

        if (is_array($bn['story'] ?? null)) {
            $this->onlyKeys($bn['story'], ['how_it_works', 'needs', 'harms', 'communication', 'narration', 'daily_numbers'], 'bn.story');
        }

        $known = $existingOrgan ? null : [
            'structures' => self::column($en['structures'] ?? [], 'slug'),
            'conditions' => self::column($en['conditions'] ?? [], 'slug'),
            'lessons' => self::column($en['lessons'] ?? [], 'slug'),
            'questions' => self::column($en['questions'] ?? [], 'key'),
        ];

        if ($existingOrgan && is_array($en['conditions'] ?? null)) {
            $known = ['conditions' => self::column($en['conditions'], 'slug')];
        }

        foreach (['structures', 'conditions', 'lessons', 'questions', 'missions', 'simulations'] as $map) {
            if (! array_key_exists($map, $bn)) {
                continue;
            }

            if (! is_array($bn[$map])) {
                $this->fail("bn.{$map}", 'a map keyed by the English identifier');

                continue;
            }

            foreach ($bn[$map] as $id => $translation) {
                if (! is_array($translation)) {
                    $this->fail("bn.{$map}.{$id}", 'must be an array of translated fields');

                    continue;
                }

                $ids = $known[$map] ?? null;

                if ($ids !== null && ! in_array((string) $id, $ids, strict: true)) {
                    $this->fail("bn.{$map}.{$id}", 'no such identifier in en.php');
                }

                $allowed = match ($map) {
                    'structures' => ['name', 'description', 'function', 'location'],
                    'conditions' => ['name', 'summary', 'causes', 'signs', 'prevention'],
                    'lessons' => ['title', 'description', 'objective', 'steps'],
                    'questions' => ['question', 'explanation', 'hint', 'options', 'rubric'],
                    'missions' => ['title', 'description', 'steps'],
                    'simulations' => ['title', 'description', 'premise', 'configuration'],
                };

                $this->onlyKeys($translation, $allowed, "bn.{$map}.{$id}");

                if ($map === 'questions' && array_key_exists('rubric', $translation)) {
                    $this->rubric($translation['rubric'], "bn.questions.{$id}.rubric");
                }
            }
        }
    }

    /*
    |---------------------------------------------------------------------------
    | Helpers
    |---------------------------------------------------------------------------
    */

    /**
     * @param  callable(mixed, string): void  $each
     */
    private function list(mixed $value, string $path, int $min, int $max, callable $each): void
    {
        if (! is_array($value) || ! array_is_list($value)) {
            $this->fail($path, "required, a list of {$min}–{$max}");

            return;
        }

        $count = count($value);

        if ($count < $min || $count > $max) {
            $this->fail($path, "must have {$min}–{$max} entries (it has {$count})");
        }

        foreach ($value as $index => $item) {
            $each($item, "{$path}.{$index}");
        }
    }

    /**
     * @param  list<string>  $fields
     */
    private function requireTexts(mixed $row, array $fields, string $path): void
    {
        if (! is_array($row)) {
            $this->fail($path, 'must be an array');

            return;
        }

        foreach ($fields as $field) {
            $this->requireText($row, $field, $path);
        }
    }

    /**
     * @param  array<array-key, mixed>  $row
     */
    private function requireText(array $row, string $field, string $path): void
    {
        $value = $row[$field] ?? null;

        if (! is_string($value) || trim($value) === '') {
            $this->fail("{$path}.{$field}", 'required, a non-empty string');
        }
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @param  list<string>  $allowed
     */
    private function onlyKeys(array $row, array $allowed, string $path): void
    {
        foreach (array_keys($row) as $key) {
            if (! in_array($key, $allowed, strict: true)) {
                $this->fail("{$path}.{$key}", 'not a translatable field here (allowed: '.implode(', ', $allowed).')');
            }
        }
    }

    /**
     * @return list<string>
     */
    private static function column(mixed $rows, string $key): array
    {
        $values = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (is_array($row) && is_string($row[$key] ?? null)) {
                $values[] = $row[$key];
            }
        }

        return $values;
    }

    private static function isVector(mixed $value): bool
    {
        if (! is_array($value) || ! array_is_list($value) || count($value) !== 3) {
            return false;
        }

        foreach ($value as $component) {
            if (! is_int($component) && ! is_float($component)) {
                return false;
            }
        }

        return true;
    }

    private function fail(string $path, string $message): void
    {
        $this->errors[] = ($path === '' ? '' : "{$path}: ").$message;
    }
}
