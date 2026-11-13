<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\EducationLevel;
use App\Enums\KnowledgeDocumentStatus;
use App\Enums\KnowledgeSourceType;
use App\Models\KnowledgeDocument;
use App\Models\Organ;
use App\Services\Rag\KnowledgeDocumentData;
use App\Services\Rag\KnowledgeService;
use Illuminate\Database\Seeder;
use RuntimeException;
use Throwable;

/**
 * One reference document per organ and language for the tutor to cite
 * (docs/handovers/18-showcase-program.md W1-BANK-B; handover 19 lane C8).
 *
 * DemoSeeder indexes five short heart passages for the PRD §44 journey, each
 * tagged to a single structure. This adds the organ-level material: overview,
 * structures (named exactly as the anatomy seeders name them), function,
 * physiology, common conditions, key numbers and study tips. The heart
 * document is organ-wide and titled differently, so the two seeders never
 * write the same row.
 *
 * The prose lives in `database/seeders/data/knowledge/<organ>.md` (English)
 * and `database/seeders/data/knowledge/bn/<organ>.md` (Bangla), and is
 * original material written for this application, under the same licence
 * gate as the rest of the corpus (DemoSeeder note 3). Every document is
 * tagged with its locale; retrieval prefers the reader's and falls back to
 * English. A Bangla guide closes each heading on the English term in
 * parentheses — "### বাম নিলয় (Left ventricle)" — which is how the offline
 * tutor finds where a Bangla heading ends (TextMatcher::sections).
 *
 * An organ whose row does not exist yet is skipped: the taxonomy seeder
 * creates the 35 body organs, and a partial seed (a test that seeds only the
 * nine original organs) indexes what it can.
 *
 * Like DemoSeeder, it goes through the real ingest pipeline —
 * `KnowledgeService::storeText` → ProcessKnowledgeDocument →
 * GenerateEmbeddings → SyncVectorStore — with the queue forced to `sync` for
 * the duration, so the seeder returns with every document indexed whatever
 * `QUEUE_CONNECTION` says.
 *
 * Idempotent by title. A document that is already indexed with identical text
 * is left alone; one whose Markdown has since been edited, or that never
 * finished ingest, is deleted through KnowledgeService (vectors, chunks and
 * file) and ingested again, so a reseed never doubles the corpus and never
 * leaves stale passages behind.
 */
final class KnowledgeCorpusSeeder extends Seeder
{
    /**
     * Organ slugs, each with a Markdown file of the same name in every locale.
     *
     * @var list<string>
     */
    public const ORGANS = [
        // The nine original organs (handover 18).
        'heart', 'lungs', 'brain', 'liver', 'kidneys', 'pancreas', 'intestine', 'eyeball', 'skin',
        // The body organs (handover 19).
        'vascular-system', 'larynx', 'diaphragm', 'spinal-cord', 'peripheral-nerves', 'ear', 'nose',
        'tongue', 'stomach', 'esophagus', 'salivary-glands', 'urinary-bladder', 'thyroid-gland',
        'adrenal-glands', 'pituitary-gland', 'parathyroid-glands', 'pineal-gland', 'spleen', 'thymus',
        'tonsils', 'lymphatic-system', 'skull', 'rib-cage', 'vertebral-column', 'pelvis', 'hand',
        'knee-joint', 'biceps-brachii', 'uterus', 'ovaries', 'uterine-tubes', 'vagina', 'testes',
        'prostate-gland', 'penis',
    ];

    /** @var list<string> */
    public const LOCALES = ['en', 'bn'];

    public const SOURCE = 'AnatoLab reference guide';

    public const SOURCE_BN = 'AnatoLab সহায়িকা';

    public function __construct(private readonly KnowledgeService $knowledge) {}

    public function run(): void
    {
        $organs = Organ::query()->whereIn('slug', self::ORGANS)->get()->keyBy('slug');

        foreach (self::ORGANS as $slug) {
            $organ = $organs->get($slug);

            if (! $organ instanceof Organ) {
                $this->command->warn("KnowledgeCorpusSeeder: no organ [{$slug}] yet; its guides were skipped.");

                continue;
            }

            foreach (self::LOCALES as $locale) {
                $this->ingest($organ, $locale, self::text($slug, $locale));
            }
        }
    }

    /**
     * The citation title shown to a student, and this seeder's idempotency key.
     */
    public static function titleFor(Organ $organ, string $locale = 'en'): string
    {
        if ($locale === 'bn') {
            return self::banglaName((string) $organ->slug).': অঙ্গ-সহায়িকা';
        }

        return "{$organ->name}: organ reference guide";
    }

    /**
     * The Markdown for one organ in one language, as authored.
     */
    public static function text(string $slug, string $locale = 'en'): string
    {
        $path = __DIR__.'/data/knowledge/'.($locale === 'en' ? '' : "{$locale}/")."{$slug}.md";
        $text = is_file($path) ? file_get_contents($path) : false;

        if ($text === false || trim($text) === '') {
            throw new RuntimeException("Knowledge document for [{$slug}] ({$locale}) is missing or empty at {$path}.");
        }

        return trim($text);
    }

    /**
     * The organ's Bangla name, from the Bangla guide's own title line
     * ("# হৃৎপিণ্ড (Heart)"), so the citation never depends on whether the
     * organ's translations have been seeded yet.
     */
    public static function banglaName(string $slug): string
    {
        $first = strtok(self::text($slug, 'bn'), "\n");
        $name = trim((string) preg_replace(['/^#\s*/u', '/\s*\([^()]*\)\s*$/u'], '', (string) $first));

        if ($name === '') {
            throw new RuntimeException("The Bangla guide for [{$slug}] has no title line.");
        }

        return $name;
    }

    private function ingest(Organ $organ, string $locale, string $text): void
    {
        $title = self::titleFor($organ, $locale);

        $existing = KnowledgeDocument::query()->where('title', $title)->get();

        foreach ($existing as $document) {
            if ($this->isCurrent($document, $text)) {
                if ($document->locale === null) {
                    // Indexed before documents carried a language: English.
                    $document->locale = $locale;
                    $document->save();
                }

                return;
            }
        }

        // Anything left under this title is stale — an older text, or a pass
        // that never finished. Removing it before re-ingesting is what keeps a
        // reseed from doubling the corpus.
        foreach ($existing as $document) {
            $this->knowledge->delete($document);
        }

        $connection = config('queue.default');

        config(['queue.default' => 'sync']);

        $name = $locale === 'bn' ? self::banglaName((string) $organ->slug) : $organ->name;

        try {
            $this->knowledge->storeText($text, new KnowledgeDocumentData(
                title: $title,
                source: ($locale === 'bn' ? self::SOURCE_BN : self::SOURCE)." — {$name}",
                sourceType: KnowledgeSourceType::Reference,
                organId: (int) $organ->getKey(),
                structureId: null,
                educationLevel: EducationLevel::HighSchool->value,
                contentType: 'reference',
                locale: $locale,
            ));
        } finally {
            config(['queue.default' => $connection]);
        }
    }

    /**
     * Indexed, chunked, and built from exactly this text.
     */
    private function isCurrent(KnowledgeDocument $document, string $text): bool
    {
        if ($document->status !== KnowledgeDocumentStatus::Indexed || ! $document->chunks()->exists()) {
            return false;
        }

        try {
            return $this->knowledge->extractText($document) === $text;
        } catch (Throwable) {
            // The stored file is gone or unreadable: re-ingest from source.
            return false;
        }
    }
}
