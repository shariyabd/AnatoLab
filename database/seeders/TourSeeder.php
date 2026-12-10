<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\HealthTopicType;
use App\Enums\TourStopKind;
use App\Models\AnatomicalStructure;
use App\Models\AnatomyPathway;
use App\Models\Organ;
use App\Models\Question;
use App\Models\Tour;
use App\Models\TourStop;
use Illuminate\Console\Command;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Guided tours (handover 31), one file per tour in
 * `database/seeders/data/tours/`.
 *
 * Runs after organs, structures, pathways and the question bank exist.
 * Everything is resolved by slug, and questions by (organ, English question
 * text). A structure, pathway, health topic or question that does not
 * resolve is skipped with a warning, never invented; a stop left with
 * nothing to show is skipped the same way.
 *
 * It never creates health content: a health stop only names topics, and
 * what it shows is whatever a human approved.
 *
 * Idempotent: the tour is matched by slug, stops by (tour, key); stops no
 * longer in the file are removed and the question set is synced.
 */
final class TourSeeder extends Seeder
{
    private ?Command $console = null;

    public function __construct(private readonly ?string $dataPath = null) {}

    public function run(): void
    {
        foreach ($this->files() as $file) {
            /** @var array<string, mixed> $definition */
            $definition = require $file;

            $this->seedTour($definition, basename($file));
        }
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function seedTour(array $definition, string $file): void
    {
        $slug = (string) $definition['slug'];
        $organ = Organ::query()->where('slug', (string) $definition['organ'])->first();

        if (! $organ instanceof Organ) {
            $this->warn("Tour [{$slug}] ({$file}): organ [{$definition['organ']}] does not exist; tour skipped.");

            return;
        }

        /** @var array{en: string, bn: string} $title */
        $title = $definition['title'];
        /** @var array{en: string, bn: string}|null $summary */
        $summary = $definition['summary'] ?? null;

        $tour = Tour::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'organ_id' => $organ->id,
                'title' => $title['en'],
                'summary' => $summary['en'] ?? null,
                'aliases' => $definition['aliases'] ?? null,
                'is_published' => (bool) ($definition['is_published'] ?? false),
                'position' => (int) ($definition['position'] ?? 0),
            ],
        );

        $tour->setTranslations('bn', array_filter(
            ['title' => $title['bn'], 'summary' => $summary['bn'] ?? null],
            static fn (?string $value): bool => $value !== null,
        ));

        /** @var list<array<string, mixed>> $stops */
        $stops = $definition['stops'];
        $this->seedStops($tour, $organ, $stops);

        /** @var list<string> $questions */
        $questions = $definition['questions'] ?? [];
        $this->seedQuestions($tour, $organ, $questions);
    }

    /**
     * @param  list<array<string, mixed>>  $stops
     */
    private function seedStops(Tour $tour, Organ $organ, array $stops): void
    {
        $kept = [];

        foreach ($stops as $stop) {
            $attributes = $this->resolveStop($tour, $organ, $stop);

            if ($attributes !== null) {
                $kept[] = ['stop' => $stop, 'attributes' => $attributes];
            }
        }

        $keys = array_map(static fn (array $item): string => (string) $item['stop']['key'], $kept);

        // Drop stops no longer authored, then park positions out of the way so
        // a reordered file cannot collide with unique(tour_id, position).
        $tour->stops()->whereNotIn('key', $keys)->get()->each->delete();
        $existing = TourStop::query()->where('tour_id', $tour->id)->get();

        foreach ($existing as $row) {
            $row->update(['position' => $row->position + 1000]);
        }

        foreach ($kept as $index => $item) {
            /** @var array<string, mixed> $stop */
            $stop = $item['stop'];
            /** @var array{en: string, bn: string} $title */
            $title = $stop['title'];
            /** @var array{en: string, bn: string}|null $intro */
            $intro = $stop['intro'] ?? null;

            $row = TourStop::query()->updateOrCreate(
                ['tour_id' => $tour->id, 'key' => (string) $stop['key']],
                [
                    'position' => $index + 1,
                    'title' => $title['en'],
                    'intro' => $intro['en'] ?? null,
                    'estimated_seconds' => (int) $stop['estimated_seconds'],
                    ...$item['attributes'],
                ],
            );

            $row->setTranslations('bn', array_filter(
                ['title' => $title['bn'], 'intro' => $intro['bn'] ?? null],
                static fn (?string $value): bool => $value !== null,
            ));
        }
    }

    /**
     * The kind-specific columns, or null when the stop has nothing to show.
     *
     * @param  array<string, mixed>  $stop
     * @return array<string, mixed>|null
     */
    private function resolveStop(Tour $tour, Organ $organ, array $stop): ?array
    {
        $key = (string) $stop['key'];
        $kind = TourStopKind::tryFrom((string) $stop['kind']);
        $where = "Tour [{$tour->slug}] stop [{$key}]";

        if ($kind === null) {
            $this->warn("{$where}: unknown kind [{$stop['kind']}]; stop skipped.");

            return null;
        }

        $base = ['kind' => $kind, 'pathway_id' => null, 'structure_slugs' => null, 'health_topics' => null];

        switch ($kind) {
            case TourStopKind::Structures:
                /** @var list<string> $wanted */
                $wanted = $stop['structures'] ?? [];
                $found = AnatomicalStructure::query()
                    ->where('organ_id', $organ->id)
                    ->whereIn('slug', $wanted)
                    ->pluck('slug')
                    ->all();
                $slugs = [];

                foreach ($wanted as $slug) {
                    if (in_array($slug, $found, true)) {
                        $slugs[] = $slug;
                    } else {
                        $this->warn("{$where}: structure [{$organ->slug}/{$slug}] does not exist; skipped.");
                    }
                }

                if ($slugs === []) {
                    $this->warn("{$where}: no structure resolved; stop skipped.");

                    return null;
                }

                return ['structure_slugs' => $slugs] + $base;

            case TourStopKind::Pathway:
                $pathwayId = AnatomyPathway::query()->where('slug', (string) ($stop['pathway'] ?? ''))->value('id');

                if ($pathwayId === null) {
                    $this->warn("{$where}: pathway [".($stop['pathway'] ?? '').'] does not exist; stop skipped.');

                    return null;
                }

                return ['pathway_id' => (int) $pathwayId] + $base;

            case TourStopKind::Health:
                /** @var list<string> $wantedTopics */
                $wantedTopics = $stop['health_topics'] ?? [];
                $topics = [];

                foreach ($wantedTopics as $topic) {
                    if (HealthTopicType::tryFrom($topic) !== null) {
                        $topics[] = $topic;
                    } else {
                        $this->warn("{$where}: health topic [{$topic}] is unknown; skipped.");
                    }
                }

                if ($topics === []) {
                    $this->warn("{$where}: no health topic resolved; stop skipped.");

                    return null;
                }

                return ['health_topics' => $topics] + $base;

            case TourStopKind::Story:
            case TourStopKind::Assessment:
                return $base;
        }
    }

    /**
     * @param  list<string>  $texts  exact English question text, in order
     */
    private function seedQuestions(Tour $tour, Organ $organ, array $texts): void
    {
        $ids = Question::query()
            ->where('organ_id', $organ->id)
            ->whereIn('question', $texts)
            ->orderBy('id')
            ->get(['id', 'question'])
            ->unique('question')
            ->pluck('id', 'question');

        $sync = [];

        foreach ($texts as $text) {
            $id = $ids->get($text);

            if ($id === null) {
                $this->warn("Tour [{$tour->slug}]: question \"{$text}\" is not in the {$organ->slug} bank; skipped.");

                continue;
            }

            $sync[(int) $id] = ['position' => count($sync) + 1];
        }

        $tour->questions()->sync($sync);
    }

    private function warn(string $message): void
    {
        Log::warning($message);
        $this->console?->warn($message);
    }

    /**
     * Keep a nullable handle on the console: the parent's `$command` is typed
     * as always set, and it is not when a test runs the seeder directly.
     *
     * @return $this
     */
    public function setCommand(Command $command)
    {
        $this->console = $command;

        return parent::setCommand($command);
    }

    /**
     * @return list<string>
     */
    private function files(): array
    {
        $directory = $this->dataPath ?? database_path('seeders/data/tours');
        $files = glob($directory.'/*.php');

        if ($files === false) {
            throw new RuntimeException("Cannot read tour data in [{$directory}].");
        }

        sort($files);

        return $files;
    }
}
