<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\HealthAgeBand;
use App\Enums\HealthSourceType;
use App\Enums\HealthTopicType;
use App\Enums\NutritionRole;
use App\Enums\ReviewStatus;
use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
use App\Models\HealthSource;
use App\Models\HealthStatement;
use App\Models\HealthTopic;
use App\Models\Organ;
use App\Models\RedFlag;
use App\Models\User;
use App\Services\Health\HealthAudience;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Loads sourced health content from `database/seeders/data/health/<dir>/`
 * (handover 36). Runs after BodyContentSeeder: subjects must already exist.
 *
 * Content enters only through these files, and only with a source
 * (final PRD program §2 rule 8):
 *
 * - Every statement and red flag names a source slug that is in the same file
 *   or already in the register; anything else stops the seeder.
 * - Unknown keys, topics, age bands, source types and trust tiers stop the
 *   seeder with the file and row named.
 * - A row whose `review` is null seeds as `draft`. Only a `review` block —
 *   `['by' => …, 'at' => 'YYYY-MM-DD', 'notes' => …]`, written by a human —
 *   seeds `approved`, with `reviewed_by` = the seeded reviewer system user and
 *   the named reviewer recorded in `review_notes`. This seeder never approves
 *   anything on its own.
 * - Idempotent: rows are upserted by `key` / `slug`. Unchanged content keeps
 *   its review state (including approvals made in the admin queue); changed
 *   content without a review block goes back to `draft`, and an approved
 *   statement's `content_version` goes up by one.
 *
 * `bn.php` holds Bangla only, keyed by statement `key` and red flag `slug`:
 *
 *     return [
 *         'statements' => ['heart-activity' => '…'],
 *         'red_flags' => ['chest-pain' => ['label' => '…', 'description' => '…', 'action_text' => '…']],
 *     ];
 */
final class HealthContentSeeder extends Seeder
{
    public const REVIEWER_EMAIL = 'health-reviewer@system.invalid';

    private const FILE_KEYS = ['sources', 'topics', 'red_flags'];

    private const SOURCE_KEYS = ['slug', 'title', 'publisher', 'url', 'source_type', 'trust_tier', 'accessed_at', 'licence_note'];

    private const TOPIC_KEYS = ['subject', 'topic', 'statements'];

    private const STATEMENT_KEYS = ['key', 'body', 'age_band', 'nutrition_role', 'regions', 'source', 'evidence_reference', 'review'];

    private const RED_FLAG_KEYS = ['slug', 'label', 'description', 'action_text', 'body_system', 'regions', 'source', 'review'];

    private const BN_KEYS = ['statements', 'red_flags'];

    private const RED_FLAG_BN_FIELDS = ['label', 'description', 'action_text'];

    public function __construct(private readonly ?string $dataPath = null) {}

    public function run(): void
    {
        foreach ($this->directories() as $name => $directory) {
            $en = self::load("{$directory}/en.php") ?? throw new RuntimeException("Health data [{$name}] has no en.php.");
            $bn = self::load("{$directory}/bn.php") ?? [];

            DB::transaction(function () use ($name, $en, $bn): void {
                $this->seedDirectory($name, $en, $bn);
            });
        }
    }

    /**
     * @param  array<mixed>  $en
     * @param  array<mixed>  $bn
     */
    private function seedDirectory(string $name, array $en, array $bn): void
    {
        $where = "health/{$name}/en.php";
        self::refuseUnknownKeys($en, self::FILE_KEYS, $where);
        self::refuseUnknownKeys($bn, self::BN_KEYS, "health/{$name}/bn.php");

        foreach (self::listOf($en, 'sources', $where) as $index => $source) {
            $this->seedSource($source, "{$where} sources[{$index}]");
        }

        $bnStatements = self::mapOf($bn, 'statements', "health/{$name}/bn.php");
        $bnFlags = self::mapOf($bn, 'red_flags', "health/{$name}/bn.php");
        $seenKeys = [];

        foreach (self::listOf($en, 'topics', $where) as $index => $topic) {
            $seenKeys = [...$seenKeys, ...$this->seedTopic($topic, $index, $bnStatements, "{$where} topics[{$index}]")];
        }

        foreach (array_keys($bnStatements) as $key) {
            if (! in_array($key, $seenKeys, strict: true)) {
                throw new RuntimeException("health/{$name}/bn.php translates statement [{$key}], which en.php does not define.");
            }
        }

        $seenSlugs = [];

        foreach (self::listOf($en, 'red_flags', $where) as $index => $flag) {
            $seenSlugs[] = $this->seedRedFlag($flag, $index, $bnFlags, "{$where} red_flags[{$index}]");
        }

        foreach (array_keys($bnFlags) as $slug) {
            if (! in_array($slug, $seenSlugs, strict: true)) {
                throw new RuntimeException("health/{$name}/bn.php translates red flag [{$slug}], which en.php does not define.");
            }
        }
    }

    /**
     * @param  array<mixed>  $row
     */
    private function seedSource(array $row, string $where): void
    {
        self::refuseUnknownKeys($row, self::SOURCE_KEYS, $where);

        $slug = self::requiredString($row, 'slug', $where);

        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            throw new RuntimeException("{$where}: slug [{$slug}] must be lower-case words joined by hyphens.");
        }

        $url = self::requiredString($row, 'url', $where);

        if (filter_var($url, FILTER_VALIDATE_URL) === false || ! Str::startsWith($url, ['https://', 'http://'])) {
            throw new RuntimeException("{$where}: url [{$url}] is not a web address.");
        }

        $type = HealthSourceType::tryFrom(self::requiredString($row, 'source_type', $where))
            ?? throw new RuntimeException("{$where}: unknown source_type. Allowed: ".implode(', ', HealthSourceType::values()).'.');

        $tier = $row['trust_tier'] ?? null;

        if (! is_int($tier) || ! in_array($tier, HealthSource::TRUST_TIERS, strict: true)) {
            throw new RuntimeException("{$where}: trust_tier must be 1, 2 or 3.");
        }

        $licence = $row['licence_note'] ?? null;

        HealthSource::query()->updateOrCreate(['slug' => $slug], [
            'title' => self::requiredString($row, 'title', $where),
            'publisher' => self::requiredString($row, 'publisher', $where),
            'url' => $url,
            'source_type' => $type,
            'trust_tier' => $tier,
            'accessed_at' => self::date($row, 'accessed_at', $where),
            'licence_note' => is_string($licence) ? $licence : null,
        ]);
    }

    /**
     * @param  array<mixed>  $row
     * @param  array<string, mixed>  $bnStatements
     * @return list<string> the statement keys seeded
     */
    private function seedTopic(array $row, int $position, array $bnStatements, string $where): array
    {
        self::refuseUnknownKeys($row, self::TOPIC_KEYS, $where);

        $subject = $this->resolveSubject(self::requiredString($row, 'subject', $where), $where);
        $type = HealthTopicType::tryFrom(self::requiredString($row, 'topic', $where))
            ?? throw new RuntimeException("{$where}: unknown topic. Allowed: ".implode(', ', HealthTopicType::values()).'.');

        $topic = HealthTopic::query()->updateOrCreate(
            [
                'subject_type' => HealthTopic::subjectTypeFor($subject),
                'subject_id' => $subject->getKey(),
                'topic' => $type->value,
            ],
            ['position' => $position],
        );

        $keys = [];

        foreach (self::listOf($row, 'statements', $where) as $index => $statement) {
            $keys[] = $this->seedStatement($topic, $statement, $index, $bnStatements, "{$where} statements[{$index}]");
        }

        return $keys;
    }

    /**
     * @param  array<mixed>  $row
     * @param  array<string, mixed>  $bnStatements
     */
    private function seedStatement(HealthTopic $topic, array $row, int $position, array $bnStatements, string $where): string
    {
        self::refuseUnknownKeys($row, self::STATEMENT_KEYS, $where);

        $key = self::requiredString($row, 'key', $where);
        $source = $this->resolveSource($row, $where);
        $band = HealthAgeBand::tryFrom(is_string($row['age_band'] ?? null) ? $row['age_band'] : 'all')
            ?? throw new RuntimeException("{$where}: unknown age_band. Allowed: ".implode(', ', HealthAgeBand::values()).'.');
        $role = null;

        if (($row['nutrition_role'] ?? null) !== null) {
            $role = NutritionRole::tryFrom((string) (is_string($row['nutrition_role']) ? $row['nutrition_role'] : ''))
                ?? throw new RuntimeException("{$where}: unknown nutrition_role. Allowed: ".implode(', ', NutritionRole::values()).'.');
        }

        $review = self::review($row, $where);
        $bnBody = $bnStatements[$key] ?? null;

        if ($bnBody !== null && ! is_string($bnBody)) {
            throw new RuntimeException("Bangla for statement [{$key}] must be a string.");
        }

        $statement = HealthStatement::query()->firstOrNew(['key' => $key]);

        if ($statement->exists && $statement->health_topic_id !== $topic->id) {
            throw new RuntimeException("{$where}: statement key [{$key}] already belongs to another topic.");
        }

        $statement->fill([
            'health_topic_id' => $topic->id,
            'body' => self::requiredString($row, 'body', $where),
            'age_band' => $band,
            'nutrition_role' => $role,
            'regions' => self::regions($row, $where),
            'health_source_id' => $source->id,
            'evidence_reference' => self::requiredString($row, 'evidence_reference', $where),
            'position' => $position,
        ]);

        $bnChanged = $bnBody !== null && $bnBody !== $this->storedBn($statement, 'body');
        $contentChanged = $statement->exists
            && ($bnChanged || $statement->isDirty(['body', 'age_band', 'nutrition_role', 'regions', 'health_source_id', 'evidence_reference']));

        if ($review !== null) {
            $this->markReviewed($statement, $review);
        } elseif ($contentChanged && in_array($statement->review_status, [ReviewStatus::Approved, ReviewStatus::InReview], strict: true)) {
            if ($statement->review_status === ReviewStatus::Approved) {
                $statement->content_version += 1;
            }

            $statement->review_status = ReviewStatus::Draft;
        }

        $statement->save();

        if ($bnChanged) {
            $statement->setTranslation('bn', 'body', $bnBody);
        }

        return $key;
    }

    /**
     * @param  array<mixed>  $row
     * @param  array<string, mixed>  $bnFlags
     */
    private function seedRedFlag(array $row, int $position, array $bnFlags, string $where): string
    {
        self::refuseUnknownKeys($row, self::RED_FLAG_KEYS, $where);

        $slug = self::requiredString($row, 'slug', $where);
        $source = $this->resolveSource($row, $where);
        $system = null;

        if (($row['body_system'] ?? null) !== null) {
            $systemSlug = is_string($row['body_system']) ? $row['body_system'] : '';
            $system = BodySystem::query()->where('slug', $systemSlug)->first()
                ?? throw new RuntimeException("{$where}: body system [{$systemSlug}] does not exist.");
        }

        $bn = $bnFlags[$slug] ?? [];

        if (! is_array($bn)) {
            throw new RuntimeException("Bangla for red flag [{$slug}] must be an array.");
        }

        self::refuseUnknownKeys($bn, self::RED_FLAG_BN_FIELDS, "Bangla for red flag [{$slug}]");

        $flag = RedFlag::query()->firstOrNew(['slug' => $slug]);
        $flag->fill([
            'body_system_id' => $system?->id,
            'label' => self::requiredString($row, 'label', $where),
            'description' => self::requiredString($row, 'description', $where),
            'action_text' => self::requiredString($row, 'action_text', $where),
            'health_source_id' => $source->id,
            'regions' => self::regions($row, $where),
            'position' => $position,
        ]);

        $bnChanged = [];

        foreach ($bn as $field => $value) {
            if (! is_string($value)) {
                throw new RuntimeException("Bangla [{$field}] for red flag [{$slug}] must be a string.");
            }

            if ($value !== $this->storedBn($flag, (string) $field)) {
                $bnChanged[(string) $field] = $value;
            }
        }

        $review = self::review($row, $where);

        if ($review !== null) {
            // A human-written review block; red flags record no reviewer columns.
            $flag->review_status = ReviewStatus::Approved;
        } elseif ($flag->exists && ($flag->isDirty() || $bnChanged !== []) && $flag->review_status === ReviewStatus::Approved) {
            $flag->review_status = ReviewStatus::Draft;
        }

        $flag->save();

        if ($bnChanged !== []) {
            $flag->setTranslations('bn', $bnChanged);
        }

        return $slug;
    }

    /**
     * @param  array{by: string, at: string, notes: string}  $review
     */
    private function markReviewed(HealthStatement $statement, array $review): void
    {
        $statement->review_status = ReviewStatus::Approved;
        $statement->reviewed_at = Carbon::parse($review['at']);
        $statement->reviewed_by = $this->reviewer()->id;
        $statement->review_notes = "Reviewed by {$review['by']}: {$review['notes']}";
        $statement->approved_body = $statement->body;
    }

    /**
     * The system account a data-file approval is attributed to. Not an
     * administrator, with an unusable random password: it records who
     * approved through a file, it does not log in.
     */
    private function reviewer(): User
    {
        $existing = User::query()->where('email', self::REVIEWER_EMAIL)->first();

        if ($existing !== null) {
            return $existing;
        }

        return User::query()->create([
            'name' => 'Health content reviewer (data file)',
            'email' => self::REVIEWER_EMAIL,
            'password' => Str::random(64),
        ]);
    }

    private function resolveSubject(string $reference, string $where): Model
    {
        [$type, $slug] = array_pad(explode(':', $reference, 2), 2, '');

        $subject = match ($type) {
            'system' => BodySystem::query()->where('slug', $slug)->first(),
            'organ' => Organ::query()->where('slug', $slug)->first(),
            'structure' => $this->resolveStructure($slug),
            default => throw new RuntimeException("{$where}: subject [{$reference}] must be system:<slug>, organ:<slug> or structure:<organ-slug>/<structure-slug>."),
        };

        return $subject ?? throw new RuntimeException("{$where}: subject [{$reference}] does not exist. Seed anatomy first.");
    }

    private function resolveStructure(string $path): ?AnatomicalStructure
    {
        [$organSlug, $structureSlug] = array_pad(explode('/', $path, 2), 2, '');
        $organ = Organ::query()->where('slug', $organSlug)->first();

        return $organ === null
            ? null
            : AnatomicalStructure::query()->where('organ_id', $organ->id)->where('slug', $structureSlug)->first();
    }

    /**
     * @param  array<mixed>  $row
     */
    private function resolveSource(array $row, string $where): HealthSource
    {
        $slug = $row['source'] ?? null;

        if (! is_string($slug) || $slug === '') {
            throw new RuntimeException("{$where}: has no source. Every health statement and red flag must cite a source slug.");
        }

        return HealthSource::query()->where('slug', $slug)->first()
            ?? throw new RuntimeException("{$where}: source [{$slug}] is not in this file's sources or the source register.");
    }

    private function storedBn(HealthStatement|RedFlag $model, string $field): ?string
    {
        if (! $model->exists) {
            return null;
        }

        /** @var string|null $value */
        $value = $model->translations()->where('locale', 'bn')->where('field', $field)->value('value');

        return $value;
    }

    /**
     * @param  array<mixed>  $row
     * @return array{by: string, at: string, notes: string}|null
     */
    private static function review(array $row, string $where): ?array
    {
        $review = $row['review'] ?? null;

        if ($review === null) {
            return null;
        }

        if (! is_array($review)) {
            throw new RuntimeException("{$where}: review must be null or ['by' => …, 'at' => …, 'notes' => …].");
        }

        self::refuseUnknownKeys($review, ['by', 'at', 'notes'], "{$where} review");

        return [
            'by' => self::requiredString($review, 'by', "{$where} review"),
            'at' => self::date($review, 'at', "{$where} review"),
            'notes' => self::requiredString($review, 'notes', "{$where} review"),
        ];
    }

    /**
     * @param  array<mixed>  $row
     * @return list<string>|null
     */
    private static function regions(array $row, string $where): ?array
    {
        $regions = $row['regions'] ?? null;

        if ($regions === null) {
            return null;
        }

        if (! is_array($regions) || $regions === []) {
            throw new RuntimeException("{$where}: regions must be null or a non-empty list of two-letter codes.");
        }

        $codes = [];

        foreach ($regions as $code) {
            if (! is_string($code) || preg_match('/^[A-Za-z]{2}$/', $code) !== 1) {
                throw new RuntimeException("{$where}: region codes must be ISO 3166-1 alpha-2, e.g. 'BD'.");
            }

            $codes[] = (string) HealthAudience::normaliseRegion($code);
        }

        return array_values(array_unique($codes));
    }

    /**
     * @param  array<mixed>  $row
     */
    private static function requiredString(array $row, string $key, string $where): string
    {
        $value = $row[$key] ?? null;

        if (! is_string($value) || trim($value) === '') {
            throw new RuntimeException("{$where}: [{$key}] is required.");
        }

        return trim($value);
    }

    /**
     * @param  array<mixed>  $row
     */
    private static function date(array $row, string $key, string $where): string
    {
        $value = self::requiredString($row, $key, $where);

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value);
        } catch (Throwable) {
            $date = null;
        }

        if (! $date instanceof Carbon || $date->format('Y-m-d') !== $value) {
            throw new RuntimeException("{$where}: [{$key}] must be a YYYY-MM-DD date.");
        }

        return $value;
    }

    /**
     * @param  array<mixed>  $row
     * @param  list<string>  $allowed
     */
    private static function refuseUnknownKeys(array $row, array $allowed, string $where): void
    {
        $unknown = array_diff(array_map('strval', array_keys($row)), $allowed);

        if ($unknown !== []) {
            throw new RuntimeException("{$where}: unknown key(s) [".implode(', ', $unknown).']. Allowed: '.implode(', ', $allowed).'.');
        }
    }

    /**
     * @param  array<mixed>  $row
     * @return list<array<mixed>>
     */
    private static function listOf(array $row, string $key, string $where): array
    {
        $list = $row[$key] ?? [];

        if (! is_array($list) || ! array_is_list($list)) {
            throw new RuntimeException("{$where}: [{$key}] must be a list.");
        }

        foreach ($list as $index => $item) {
            if (! is_array($item)) {
                throw new RuntimeException("{$where}: [{$key}][{$index}] must be an array.");
            }
        }

        /** @var list<array<mixed>> $list */
        return $list;
    }

    /**
     * @param  array<mixed>  $row
     * @return array<string, mixed>
     */
    private static function mapOf(array $row, string $key, string $where): array
    {
        $map = $row[$key] ?? [];

        if (! is_array($map)) {
            throw new RuntimeException("{$where}: [{$key}] must be an array keyed by key/slug.");
        }

        $out = [];

        foreach ($map as $k => $v) {
            $out[(string) $k] = $v;
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    private function directories(): array
    {
        $paths = glob($this->dataPath().'/*', GLOB_ONLYDIR) ?: [];
        sort($paths);

        $directories = [];

        foreach ($paths as $path) {
            $directories[basename($path)] = $path;
        }

        return $directories;
    }

    /**
     * @return array<mixed>|null
     */
    private static function load(string $path): ?array
    {
        if (! is_file($path)) {
            return null;
        }

        $data = require $path;

        if (! is_array($data)) {
            throw new RuntimeException("{$path} must return an array.");
        }

        return $data;
    }

    private function dataPath(): string
    {
        return rtrim($this->dataPath ?? __DIR__.'/data/health', '/');
    }
}
