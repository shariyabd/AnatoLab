<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\BodySystem;
use App\Models\Organ;
use Database\Seeders\BodyContentSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Scratch copies of the body content data and of the public model folder, so
 * a test can seed the real stomach content against a GLB and manifest it
 * controls — never against public/, which other lanes write concurrently.
 */
final class BodyContentFixture
{
    public readonly string $root;

    public readonly string $dataPath;

    public readonly string $publicPath;

    public function __construct()
    {
        $this->root = sys_get_temp_dir().'/anatolab-body-'.Str::random(12);
        $this->dataPath = $this->root.'/data';
        $this->publicPath = $this->root.'/public';

        File::ensureDirectoryExists($this->dataPath);
        File::ensureDirectoryExists($this->publicPath.'/models/bp3d/organs');
    }

    /**
     * Copy one shipped organ directory into the scratch data folder.
     */
    public function withShippedOrgan(string $slug): self
    {
        File::copyDirectory(database_path("seeders/data/body/{$slug}"), "{$this->dataPath}/{$slug}");

        return $this;
    }

    /**
     * @param  array<array-key, mixed>  $en
     * @param  array<array-key, mixed>|null  $bn
     */
    public function withFiles(string $slug, ?array $en, ?array $bn = null): self
    {
        File::ensureDirectoryExists("{$this->dataPath}/{$slug}");

        if ($en !== null) {
            File::put("{$this->dataPath}/{$slug}/en.php", '<?php return '.var_export($en, true).';');
        }

        if ($bn !== null) {
            File::put("{$this->dataPath}/{$slug}/bn.php", '<?php return '.var_export($bn, true).';');
        }

        return $this;
    }

    public function withModel(string $slug): self
    {
        File::put($this->publicPath.'/'.BodyContentSeeder::modelPathFor($slug), 'glTF-fixture');

        return $this;
    }

    /**
     * @param  list<array<string, mixed>>  $organs
     */
    public function withManifest(array $organs): self
    {
        File::put($this->publicPath.'/models/bp3d/manifest.json', json_encode([
            'version' => 1,
            'organs' => $organs,
        ], JSON_THROW_ON_ERROR));

        return $this;
    }

    /**
     * The manifest row the pilot wrote for the stomach, trimmed to what the
     * seeder reads.
     *
     * @param  list<string>|null  $nodes  only these nodes; null for all eight
     * @return array<string, mixed>
     */
    public static function stomachManifestRow(?array $nodes = null): array
    {
        $anchors = [
            'stomach__cardia' => [-0.5429, 0.8361, -0.8024],
            'stomach__fundus' => [0.9625, 1.5869, -0.652],
            'stomach__body' => [1.5419, -0.0676, 0.7596],
            'stomach__pyloric-antrum' => [-0.2607, -1.4074, 0.4698],
            'stomach__pyloric-canal' => [-1.3304, -0.6504, 0.551],
            'stomach__pylorus' => [-1.6049, -1.1444, 0.8008],
            'stomach__left-gastric-artery' => [-0.5525, 0.1134, -0.0918],
            'stomach__right-gastric-artery' => [-1.013, -0.5532, 0.5834],
        ];

        $structures = [];

        foreach ($anchors as $node => $anchor) {
            if ($nodes === null || in_array($node, $nodes, true)) {
                $structures[] = ['node' => $node, 'anchor' => $anchor];
            }
        }

        return [
            'slug' => 'stomach',
            'file' => 'models/bp3d/organs/stomach.glb',
            'placement' => ['position' => [0.2265, 1.842, 0.2164], 'size' => 0.7824, 'rotation' => [0, 0, 0]],
            'structures' => $structures,
        ];
    }

    public function seeder(): BodyContentSeeder
    {
        return new BodyContentSeeder($this->dataPath, $this->publicPath);
    }

    /**
     * The digestive system and the stomach's draft taxonomy row, as
     * BodyTaxonomySeeder leaves them.
     */
    public static function draftStomach(): Organ
    {
        $system = BodySystem::query()->firstOrCreate(
            ['slug' => 'digestive'],
            ['name' => 'Digestive System', 'description' => 'Breaks food down.'],
        );

        return Organ::factory()->create([
            'slug' => 'stomach',
            'name' => 'Stomach',
            'body_system_id' => $system->getKey(),
            'model_path' => 'models/pending/stomach.glb',
            'thumbnail_path' => null,
        ]);
    }

    public function cleanUp(): void
    {
        File::deleteDirectory($this->root);
    }
}
