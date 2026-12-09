<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PathwayKind;
use App\Models\AnatomicalStructure;
use App\Models\AnatomyPathway;
use App\Models\AnatomyPathwayStep;
use App\Models\BodySystem;
use App\Models\Organ;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Pilot anatomy pathways (handover 20), one file per pathway in
 * `database/seeders/data/pathways/`.
 *
 * Runs after every organ and structure exists (after BodyContentSeeder).
 * Everything is resolved by slug, never by id. A step whose organ or
 * structure does not exist is skipped and logged, and the remaining steps are
 * renumbered from 1 in authored order — the order in the file is the truth.
 * A pathway left with fewer than two steps is kept as a draft.
 *
 * Idempotent: the pathway is matched by slug, steps by (pathway, position),
 * and steps beyond the last position are removed.
 */
final class AnatomyPathwaySeeder extends Seeder
{
    private const MIN_STEPS = 2;

    public function __construct(private readonly ?string $dataPath = null) {}

    public function run(): void
    {
        foreach ($this->files() as $file) {
            /** @var array<string, mixed> $definition */
            $definition = require $file;

            $this->seedPathway($definition, basename($file));
        }
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function seedPathway(array $definition, string $file): void
    {
        $slug = (string) $definition['slug'];
        /** @var array{en: string, bn: string} $name */
        $name = $definition['name'];
        /** @var array{en: string, bn: string} $description */
        $description = $definition['description'];
        /** @var list<array<string, mixed>> $steps */
        $steps = $definition['steps'];

        $resolved = [];

        foreach ($steps as $step) {
            $at = $this->resolveReference((string) $step['at']);

            if ($at === null) {
                $this->skip("Pathway [{$slug}] ({$file}): step [{$step['at']}] does not exist; skipped.");

                continue;
            }

            $resolved[] = ['step' => $step, 'organ' => $at[0], 'structure' => $at[1]];
        }

        $organSlug = $definition['organ'] ?? null;
        $systemSlug = $definition['body_system'] ?? null;

        $pathway = AnatomyPathway::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'name' => $name['en'],
                'kind' => PathwayKind::from((string) $definition['kind']),
                'organ_id' => is_string($organSlug) ? Organ::query()->where('slug', $organSlug)->value('id') : null,
                'body_system_id' => is_string($systemSlug) ? BodySystem::query()->where('slug', $systemSlug)->value('id') : null,
                'description' => $description['en'],
                'aliases' => $definition['aliases'] ?? null,
                'is_published' => count($resolved) >= self::MIN_STEPS,
            ],
        );

        $pathway->setTranslations('bn', ['name' => $name['bn'], 'description' => $description['bn']]);

        foreach ($resolved as $index => $item) {
            /** @var array<string, mixed> $step */
            $step = $item['step'];
            /** @var array{en: string, bn: string} $caption */
            $caption = $step['caption'];
            /** @var array{en: string, bn: string}|null $edgeLabel */
            $edgeLabel = $step['edge_label'] ?? null;

            $row = AnatomyPathwayStep::query()->updateOrCreate(
                ['pathway_id' => $pathway->id, 'position' => $index + 1],
                [
                    'organ_id' => $item['organ']->id,
                    'structure_id' => $item['structure']?->id,
                    'caption' => $caption['en'],
                    'edge_label' => $edgeLabel['en'] ?? null,
                ],
            );

            $row->setTranslations('bn', array_filter(
                ['caption' => $caption['bn'], 'edge_label' => $edgeLabel['bn'] ?? null],
                static fn (?string $value): bool => $value !== null,
            ));
        }

        $pathway->steps()->where('position', '>', count($resolved))->get()->each->delete();
    }

    /**
     * `organ-slug` (a whole-organ step) or `organ-slug/structure-slug`.
     *
     * @return array{0: Organ, 1: AnatomicalStructure|null}|null
     */
    private function resolveReference(string $reference): ?array
    {
        [$organSlug, $structureSlug] = array_pad(explode('/', $reference, 2), 2, null);

        $organ = Organ::query()->where('slug', $organSlug)->first();

        if (! $organ instanceof Organ) {
            return null;
        }

        if ($structureSlug === null) {
            return [$organ, null];
        }

        $structure = AnatomicalStructure::query()
            ->where('organ_id', $organ->id)
            ->where('slug', $structureSlug)
            ->first();

        return $structure instanceof AnatomicalStructure ? [$organ, $structure] : null;
    }

    private function skip(string $message): void
    {
        Log::warning($message);
    }

    /**
     * @return list<string>
     */
    private function files(): array
    {
        $directory = $this->dataPath ?? database_path('seeders/data/pathways');
        $files = glob($directory.'/*.php');

        if ($files === false) {
            throw new RuntimeException("Cannot read pathway data in [{$directory}].");
        }

        sort($files);

        return $files;
    }
}
