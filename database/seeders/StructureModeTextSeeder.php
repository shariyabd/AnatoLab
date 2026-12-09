<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AnatomicalStructure;
use App\Models\Organ;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Explorer descriptions and Advanced notes (handover 24), from
 * `database/seeders/data/mode-texts/<organ>.php`.
 *
 * English goes into the base columns, Bangla into content_translations.
 * Resolved by organ slug + structure slug, never by id; a structure that does
 * not exist is skipped and logged. Idempotent: re-running overwrites the same
 * columns and translation rows. Touches no other column.
 */
final class StructureModeTextSeeder extends Seeder
{
    public function __construct(private readonly ?string $dataPath = null) {}

    public function run(): void
    {
        foreach ($this->files() as $organSlug => $file) {
            /** @var array<string, array{explorer?: array<string, string>, advanced?: array<string, string>}> $rows */
            $rows = require $file;

            $organId = Organ::query()->where('slug', $organSlug)->value('id');

            if ($organId === null) {
                Log::warning("Mode texts [{$organSlug}]: organ does not exist; skipped.");

                continue;
            }

            foreach ($rows as $structureSlug => $texts) {
                $this->seedStructure((int) $organId, $organSlug, $structureSlug, $texts);
            }
        }
    }

    /**
     * @param  array{explorer?: array<string, string>, advanced?: array<string, string>}  $texts
     */
    private function seedStructure(int $organId, string $organSlug, string $structureSlug, array $texts): void
    {
        $structure = AnatomicalStructure::query()
            ->where('organ_id', $organId)
            ->where('slug', $structureSlug)
            ->first();

        if ($structure === null) {
            Log::warning("Mode texts [{$organSlug}/{$structureSlug}]: structure does not exist; skipped.");

            return;
        }

        $fields = ['explorer' => 'explorer_description', 'advanced' => 'advanced_notes'];
        $translations = [];

        foreach ($fields as $mode => $column) {
            $byLocale = $texts[$mode] ?? null;

            if ($byLocale === null) {
                continue;
            }

            if (! isset($byLocale['en'])) {
                throw new RuntimeException("Mode texts [{$organSlug}/{$structureSlug}] {$mode} has no English text.");
            }

            $structure->{$column} = $byLocale['en'];

            foreach ($byLocale as $locale => $text) {
                if ($locale !== 'en') {
                    $translations[$locale][$column] = $text;
                }
            }
        }

        $structure->save();

        foreach ($translations as $locale => $values) {
            $structure->setTranslations($locale, $values);
        }
    }

    /**
     * @return array<string, string> organ slug => file
     */
    private function files(): array
    {
        $directory = $this->dataPath ?? database_path('seeders/data/mode-texts');
        $files = glob($directory.'/*.php');

        if ($files === false) {
            throw new RuntimeException("Cannot read mode texts in [{$directory}].");
        }

        sort($files);

        $byOrgan = [];

        foreach ($files as $file) {
            $byOrgan[basename($file, '.php')] = $file;
        }

        return $byOrgan;
    }
}
