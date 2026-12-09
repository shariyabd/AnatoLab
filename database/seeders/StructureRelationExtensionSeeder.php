<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\StructureRelationType;
use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Models\StructureRelation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * The relation types appended in handover 20 (connects_to, supplies, drains,
 * innervates, regulates), across organs, from
 * `database/seeders/data/relations/*.php`.
 *
 * Each row is `[subject, type, related]` with both ends written as
 * `organ-slug/structure-slug`. Resolved by slug, never by id; a row naming a
 * structure that does not exist is skipped and logged. Idempotent on the
 * (structure, related structure, type) triple. Existing relation rows are
 * never touched, and the original four types are refused so this seeder
 * cannot redefine AnatomySeeder's edges.
 */
final class StructureRelationExtensionSeeder extends Seeder
{
    public function __construct(private readonly ?string $dataPath = null) {}

    public function run(): void
    {
        foreach ($this->files() as $file) {
            /** @var list<array{0: string, 1: string, 2: string}> $rows */
            $rows = require $file;

            foreach ($rows as [$from, $type, $to]) {
                $this->seedRelation($from, self::type($type, $file), $to, basename($file));
            }
        }
    }

    private function seedRelation(string $from, StructureRelationType $type, string $to, string $file): void
    {
        $subject = $this->resolveReference($from);
        $related = $this->resolveReference($to);

        if ($subject === null || $related === null) {
            $message = "Relation [{$from} {$type->value} {$to}] ({$file}): a structure does not exist; skipped.";
            Log::warning($message);

            return;
        }

        StructureRelation::query()->firstOrCreate([
            'structure_id' => $subject->id,
            'related_structure_id' => $related->id,
            'relation_type' => $type,
        ]);
    }

    private static function type(string $value, string $file): StructureRelationType
    {
        $type = StructureRelationType::from($value);

        if (in_array($type, [
            StructureRelationType::Adjacent,
            StructureRelationType::PartOf,
            StructureRelationType::FlowsInto,
            StructureRelationType::Counterpart,
        ], strict: true)) {
            throw new RuntimeException("[{$file}] uses [{$value}]; that type belongs to AnatomySeeder.");
        }

        return $type;
    }

    private function resolveReference(string $reference): ?AnatomicalStructure
    {
        [$organSlug, $structureSlug] = array_pad(explode('/', $reference, 2), 2, null);

        if ($structureSlug === null) {
            throw new RuntimeException("Relation end [{$reference}] must be organ-slug/structure-slug.");
        }

        $organId = Organ::query()->where('slug', $organSlug)->value('id');

        if ($organId === null) {
            return null;
        }

        return AnatomicalStructure::query()
            ->where('organ_id', $organId)
            ->where('slug', $structureSlug)
            ->first();
    }

    /**
     * @return list<string>
     */
    private function files(): array
    {
        $directory = $this->dataPath ?? database_path('seeders/data/relations');
        $files = glob($directory.'/*.php');

        if ($files === false) {
            throw new RuntimeException("Cannot read relation data in [{$directory}].");
        }

        sort($files);

        return $files;
    }
}
