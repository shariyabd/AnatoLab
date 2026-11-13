<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

use App\Enums\OrganStatus;
use App\Models\AnatomicalStructure;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\User;
use App\Services\AI\Phrasebook;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Database\Eloquent\Builder;

/**
 * The Examiner: turns a submitted assessment's Result into a debrief
 * (handover 18 §2.5, C3).
 *
 * Input is the C2 `Result` array exactly as AssessmentSessionService produces
 * it (`percent`, `passed`, `passMark`, `byOrgan[]`, `weakStructures[]`,
 * `integrity`, …). Read defensively: the glue lane wires the endpoint, and a
 * missing key degrades a sentence rather than failing the page.
 *
 * Only aggregates are used — never the per-question `review` list — so the
 * debrief cannot restate an answer, and a model phrasing the summary is handed
 * scores and names, not questions and keys. Every next-step link is built here
 * from real ids and slugs, and a structure or lesson that is not published is
 * dropped rather than linked.
 */
final class ExamDebriefAgent
{
    private const STRONG = 80;

    private const WEAK = 60;

    public function __construct(private readonly SummaryWriter $writer) {}

    /** The locale of the debrief being written; set by debrief(). */
    private string $locale = 'en';

    /**
     * @param  array<string, mixed>  $resultPayload  a C2 `Result`, its names already in $locale
     */
    public function debrief(User $user, array $resultPayload, string $locale = 'en'): Debrief
    {
        $this->locale = $locale;
        $percent = $this->int($resultPayload['percent'] ?? 0);
        $passMark = $this->int($resultPayload['passMark'] ?? 70);
        $passed = (bool) ($resultPayload['passed'] ?? $percent >= $passMark);
        $title = is_string($resultPayload['title'] ?? null) && $resultPayload['title'] !== ''
            ? $resultPayload['title']
            : $this->p('debrief.default_title');

        $byOrgan = $this->organRows($resultPayload['byOrgan'] ?? []);
        $weakStructures = $this->weakStructureRows($resultPayload['weakStructures'] ?? []);

        $strengths = $this->strengths($byOrgan, $passed, $percent);
        $focus = $this->focus($byOrgan, $weakStructures);
        $nextSteps = $this->nextSteps($byOrgan, $weakStructures);

        $integrity = is_array($resultPayload['integrity'] ?? null) ? $resultPayload['integrity'] : [];
        $flagged = (bool) ($integrity['flagged'] ?? false);
        $eventCount = $this->int($integrity['eventCount'] ?? 0);

        $fallback = $this->templatedSummary($title, $percent, $passMark, $passed, $byOrgan, $weakStructures, $flagged, $eventCount);

        $summary = $this->writer->write(
            user: $user,
            task: 'Write a short, encouraging debrief of this exam result for the student: how they did, their '
                .'strongest and weakest area, and what to do first.',
            facts: $this->facts($title, $percent, $passMark, $passed, $strengths, $focus, $nextSteps, $flagged),
            fallback: $fallback,
            locale: $locale,
        );

        return new Debrief(
            summary: $summary['text'],
            strengths: $strengths,
            focus: $focus,
            nextSteps: $nextSteps,
            source: $summary['source'],
        );
    }

    /**
     * @return list<array{slug: string, name: string, correct: int, total: int, percent: int}>
     */
    private function organRows(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $clean = [];

        foreach ($rows as $row) {
            if (! is_array($row) || ! is_string($row['name'] ?? null) || $this->int($row['total'] ?? 0) < 1) {
                continue;
            }

            $total = $this->int($row['total']);
            $correct = $this->int($row['correct'] ?? 0);

            $clean[] = [
                'slug' => is_string($row['slug'] ?? null) ? $row['slug'] : '',
                'name' => $row['name'],
                'correct' => $correct,
                'total' => $total,
                'percent' => isset($row['percent']) ? $this->int($row['percent']) : (int) round(100 * $correct / $total),
            ];
        }

        usort($clean, static fn (array $a, array $b): int => [$b['percent'], $a['name']] <=> [$a['percent'], $b['name']]);

        return $clean;
    }

    /**
     * @return list<array{id: int, name: string, organSlug: string, missed: int}>
     */
    private function weakStructureRows(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $clean = [];

        foreach ($rows as $row) {
            if (! is_array($row) || ! is_string($row['name'] ?? null)) {
                continue;
            }

            $clean[] = [
                'id' => $this->int($row['id'] ?? 0),
                'name' => $row['name'],
                'organSlug' => is_string($row['organSlug'] ?? null) ? $row['organSlug'] : '',
                'missed' => max(1, $this->int($row['missed'] ?? 1)),
            ];
        }

        usort($clean, static fn (array $a, array $b): int => [$b['missed'], $a['name']] <=> [$a['missed'], $b['name']]);

        return $clean;
    }

    /**
     * @param  list<array{slug: string, name: string, correct: int, total: int, percent: int}>  $byOrgan
     * @return list<string>
     */
    private function strengths(array $byOrgan, bool $passed, int $percent): array
    {
        $strengths = [];

        foreach ($byOrgan as $row) {
            if ($row['percent'] >= self::STRONG) {
                $strengths[] = $this->p('debrief.strength_organ', $row);
            }
        }

        if ($strengths === [] && $passed) {
            $strengths[] = $this->p('debrief.passed_with', ['percent' => $percent]);
        }

        // "Best area" only means something against another area: on a
        // one-organ paper it would praise the very score that failed.
        if ($strengths === [] && count($byOrgan) > 1 && $byOrgan[0]['correct'] > 0) {
            $best = $byOrgan[0];
            $strengths[] = $this->p('debrief.best_area', ['name' => $best['name'], 'percent' => $best['percent']]);
        }

        return array_slice($strengths, 0, 4);
    }

    /**
     * @param  list<array{slug: string, name: string, correct: int, total: int, percent: int}>  $byOrgan
     * @param  list<array{id: int, name: string, organSlug: string, missed: int}>  $weakStructures
     * @return list<string>
     */
    private function focus(array $byOrgan, array $weakStructures): array
    {
        $focus = [];

        foreach (array_slice($weakStructures, 0, 3) as $row) {
            $focus[] = $this->p('debrief.focus_missed', [
                'name' => $row['name'],
                'missed' => $row['missed'],
                's' => $row['missed'] === 1 ? '' : 's',
            ]);
        }

        foreach (array_reverse($byOrgan) as $row) {
            if ($row['percent'] < self::WEAK) {
                $focus[] = $this->p('debrief.strength_organ', $row);
            }
        }

        return array_slice($focus, 0, 5);
    }

    /**
     * Links built from ids and slugs that are checked against the database.
     *
     * @param  list<array{slug: string, name: string, correct: int, total: int, percent: int}>  $byOrgan
     * @param  list<array{id: int, name: string, organSlug: string, missed: int}>  $weakStructures
     * @return list<array{title: string, href: string}>
     */
    private function nextSteps(array $byOrgan, array $weakStructures): array
    {
        $steps = [];

        $ids = array_values(array_filter(array_column(array_slice($weakStructures, 0, 2), 'id')));
        $structures = $ids === []
            ? collect()
            : AnatomicalStructure::query()
                ->published()
                ->whereKey($ids)
                ->whereHas('organ', static fn (Builder $query): Builder => $query->where('status', OrganStatus::Published))
                ->with('organ:id,slug')
                ->get()
                ->keyBy(static fn (AnatomicalStructure $structure): int => (int) $structure->getKey());

        TranslationPreloader::load($this->locale, $structures->values());

        foreach ($ids as $id) {
            $structure = $structures->get($id);

            if ($structure instanceof AnatomicalStructure) {
                $name = $structure->translated('name', $this->locale);
                $steps[] = [
                    'title' => $this->p('debrief.next_revisit', ['name' => is_string($name) && $name !== '' ? $name : $structure->name]),
                    'href' => "/explore/{$structure->organ->slug}?structure={$structure->getKey()}",
                ];
            }
        }

        $weakestOrgan = $byOrgan === [] ? null : $byOrgan[count($byOrgan) - 1];

        if ($weakestOrgan !== null && $weakestOrgan['percent'] < self::STRONG && $weakestOrgan['slug'] !== '') {
            $lesson = Lesson::query()
                ->published()
                ->whereHas('organ', static fn (Builder $query): Builder => $query
                    ->where('status', OrganStatus::Published)
                    ->where('slug', $weakestOrgan['slug']))
                ->orderBy('id')
                ->first();

            if ($lesson instanceof Lesson) {
                $lessonTitle = $lesson->translated('title', $this->locale);
                $steps[] = [
                    'title' => $this->p('debrief.next_lesson', ['title' => is_string($lessonTitle) && $lessonTitle !== '' ? $lessonTitle : $lesson->title]),
                    'href' => "/lessons/{$lesson->slug}",
                ];
            } elseif (Organ::query()->published()->where('slug', $weakestOrgan['slug'])->exists()) {
                $steps[] = ['title' => $this->p('debrief.next_explore', ['name' => $weakestOrgan['name']]), 'href' => "/explore/{$weakestOrgan['slug']}"];
            }
        }

        if ($weakStructures !== []) {
            $steps[] = ['title' => $this->p('debrief.next_flashcards'), 'href' => '/review'];
        }

        $steps[] = ['title' => $this->p('debrief.next_exam'), 'href' => '/exams'];

        return $steps;
    }

    /**
     * @param  list<array{slug: string, name: string, correct: int, total: int, percent: int}>  $byOrgan
     * @param  list<array{id: int, name: string, organSlug: string, missed: int}>  $weakStructures
     */
    private function templatedSummary(
        string $title,
        int $percent,
        int $passMark,
        bool $passed,
        array $byOrgan,
        array $weakStructures,
        bool $flagged,
        int $eventCount,
    ): string {
        $sentences = [];

        $sentences[] = $passed
            ? $this->p('debrief.sum_passed', ['title' => $title, 'percent' => $percent, 'pass' => $passMark])
            : $this->p('debrief.sum_failed', ['title' => $title, 'percent' => $percent, 'pass' => $passMark, 'gap' => max(0, $passMark - $percent)]);

        if (count($byOrgan) > 1) {
            $best = $byOrgan[0];
            $worst = $byOrgan[count($byOrgan) - 1];

            if ($best['percent'] > $worst['percent']) {
                $sentences[] = $this->p('debrief.sum_best_worst', [
                    'best' => $best['name'],
                    'bp' => $best['percent'],
                    'worst' => $worst['name'],
                    'wp' => $worst['percent'],
                ]);
            }
        }

        if ($weakStructures !== []) {
            $sentences[] = $this->p('debrief.sum_start_with', ['name' => $weakStructures[0]['name']]);
        } elseif ($passed) {
            $sentences[] = $this->p('debrief.sum_nothing_weak');
        }

        if ($flagged) {
            $sentences[] = $this->p('debrief.sum_flagged', ['count' => $eventCount, 's' => $eventCount === 1 ? '' : 's']);
        }

        return implode(' ', $sentences);
    }

    /**
     * @param  list<string>  $strengths
     * @param  list<string>  $focus
     * @param  list<array{title: string, href: string}>  $nextSteps
     * @return list<string>
     */
    private function facts(
        string $title,
        int $percent,
        int $passMark,
        bool $passed,
        array $strengths,
        array $focus,
        array $nextSteps,
        bool $flagged,
    ): array {
        return [
            "Assessment: {$title}. Score {$percent}%, pass mark {$passMark}%, ".($passed ? 'passed.' : 'not passed.'),
            ...array_map(static fn (string $item): string => "Strength: {$item}", $strengths),
            ...array_map(static fn (string $item): string => "Focus: {$item}", $focus),
            ...($nextSteps === [] ? [] : ["First next step: {$nextSteps[0]['title']}."]),
            ...($flagged ? ['The session was flagged for integrity review.'] : []),
        ];
    }

    /**
     * @param  array<string, string|int|float>  $params
     */
    private function p(string $key, array $params = []): string
    {
        return Phrasebook::text($key, $this->locale, $params);
    }

    private function int(mixed $value): int
    {
        return is_numeric($value) ? (int) round((float) $value) : 0;
    }
}
