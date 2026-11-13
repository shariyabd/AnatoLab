<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

use App\Enums\OrganStatus;
use App\Enums\RecommendedActivity;
use App\Enums\TopicType;
use App\Models\AnatomicalStructure;
use App\Models\LearningMastery;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Organ;
use App\Models\User;
use App\Services\AI\Phrasebook;
use App\Services\Progress\Recommendation;
use App\Services\Progress\RecommendationService;
use App\Support\I18n\TranslationPreloader;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Plans the student's next study session (handover 18 §2.5, C3).
 *
 * Everything structural — which areas are weak, which lesson, which part to
 * revisit, every link — is decided here from `learning_mastery`, lessons and
 * RecommendationService. A model, when one is configured, only phrases the
 * summary from those facts (SummaryWriter); offline the summary is templated.
 * So a plan is identical in substance with or without a key, and no link in it
 * can be a hallucination.
 */
final class StudyCoachAgent
{
    /** Structure mastery at or above this is not a focus area. */
    private const STRONG_ENOUGH = 80.0;

    public function __construct(
        private readonly RecommendationService $recommendations,
        private readonly SummaryWriter $writer,
    ) {}

    /** The locale of the plan being built; set by plan(). */
    private string $locale = 'en';

    public function plan(User $user, ?CarbonImmutable $asOf = null, string $locale = 'en'): StudyPlan
    {
        $this->locale = $locale;
        $asOf ??= CarbonImmutable::now();
        $limit = max(1, (int) config('ai.agents.coach.focus_areas', 3));

        $weakStructures = $this->weakStructures($user, $limit);
        $focusAreas = [...$this->structureFocus($weakStructures), ...$this->organFocus($user, $limit, $weakStructures)];
        $focusAreas = array_slice($focusAreas, 0, $limit);

        $recommendation = $this->recommendations->recommend($user, $asOf);
        $steps = $this->steps($user, $focusAreas, $weakStructures, $recommendation);

        $summary = $this->writer->write(
            user: $user,
            task: 'Write a two-sentence summary of this study plan for the student, naming their weakest area '
                .'and the first step.',
            facts: $this->facts($focusAreas, $steps),
            fallback: $this->templatedSummary($focusAreas, $steps),
            locale: $locale,
        );

        return new StudyPlan(
            summary: $summary['text'],
            focusAreas: $focusAreas,
            steps: $steps,
            source: $summary['source'],
        );
    }

    /**
     * Attempted structures below STRONG_ENOUGH, weakest first, with their rows.
     *
     * @return list<array{structure: AnatomicalStructure, row: LearningMastery}>
     */
    private function weakStructures(User $user, int $limit): array
    {
        $rows = LearningMastery::query()
            ->forUser($user)
            ->ofType(TopicType::Structure)
            ->where('attempts', '>', 0)
            ->where('mastery_score', '<', self::STRONG_ENOUGH)
            ->orderBy('mastery_score')
            ->orderBy('topic_id')
            ->limit($limit * 3)
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $structures = AnatomicalStructure::query()
            ->published()
            ->whereKey($rows->pluck('topic_id')->all())
            ->whereHas('organ', static fn (Builder $query): Builder => $query->where('status', OrganStatus::Published))
            ->with('organ:id,slug,name,status')
            ->get()
            ->keyBy(static fn (AnatomicalStructure $structure): int => (int) $structure->getKey());

        TranslationPreloader::load($this->locale, $structures, $structures->pluck('organ')->filter()->values());

        $weak = [];

        foreach ($rows as $row) {
            $structure = $structures->get($row->topic_id);

            if ($structure instanceof AnatomicalStructure) {
                $weak[] = ['structure' => $structure, 'row' => $row];
            }

            if (count($weak) >= $limit) {
                break;
            }
        }

        return $weak;
    }

    /**
     * @param  list<array{structure: AnatomicalStructure, row: LearningMastery}>  $weak
     * @return list<FocusArea>
     */
    private function structureFocus(array $weak): array
    {
        return array_map(function (array $item): FocusArea {
            $row = $item['row'];
            $structure = $item['structure'];

            $reason = $this->p('coach.reason', [
                'correct' => (int) $row->correct_attempts,
                'attempts' => (int) $row->attempts,
                's' => $row->attempts === 1 ? '' : 's',
            ]).($row->hinted_attempts > 0
                ? $this->p('coach.reason_hinted', ['hinted' => (int) $row->hinted_attempts])
                : $this->p('coach.reason_end'));

            return new FocusArea(
                organSlug: (string) $structure->organ->slug,
                structureId: (int) $structure->getKey(),
                name: $this->nameOf($structure),
                reason: $reason,
                masteryPercent: (int) round($row->score()),
            );
        }, $weak);
    }

    /**
     * Whole organs below target that no weak structure already represents.
     *
     * @param  list<array{structure: AnatomicalStructure, row: LearningMastery}>  $weak
     * @return list<FocusArea>
     */
    private function organFocus(User $user, int $limit, array $weak): array
    {
        $target = (float) config('ai.personalisation.mastery_target', 60);
        $covered = array_map(static fn (array $item): int => (int) $item['structure']->organ_id, $weak);

        $rows = LearningMastery::query()
            ->forUser($user)
            ->ofType(TopicType::Organ)
            ->where('attempts', '>', 0)
            ->where('mastery_score', '<', $target)
            ->orderBy('mastery_score')
            ->limit($limit)
            ->get()
            ->reject(static fn (LearningMastery $row): bool => in_array($row->topic_id, $covered, true));

        if ($rows->isEmpty()) {
            return [];
        }

        $organs = Organ::query()->published()->whereKey($rows->pluck('topic_id')->all())->get()->keyBy('id');
        TranslationPreloader::load($this->locale, $organs->values());
        $areas = [];

        foreach ($rows as $row) {
            $organ = $organs->get($row->topic_id);

            if (! $organ instanceof Organ) {
                continue;
            }

            $areas[] = new FocusArea(
                organSlug: $organ->slug,
                structureId: null,
                name: $this->nameOf($organ),
                reason: $this->p('coach.organ_reason', ['score' => (int) round($row->score()), 'target' => (int) $target]),
                masteryPercent: (int) round($row->score()),
            );
        }

        return $areas;
    }

    /**
     * @param  list<FocusArea>  $focusAreas
     * @param  list<array{structure: AnatomicalStructure, row: LearningMastery}>  $weak
     * @return list<StudyStep>
     */
    private function steps(User $user, array $focusAreas, array $weak, ?Recommendation $recommendation): array
    {
        $steps = [];

        $lesson = $this->lessonFor($user, $focusAreas);

        if ($lesson instanceof Lesson) {
            $steps[] = new StudyStep(
                kind: StudyStep::KIND_LESSON,
                title: $this->translatedTitle($lesson),
                detail: $this->p('coach.lesson_detail', ['organ' => $this->nameOf($lesson->organ)]),
                href: "/lessons/{$lesson->slug}",
            );
        } elseif ($recommendation instanceof Recommendation && $recommendation->activity === RecommendedActivity::Lesson) {
            // RecommendationService writes its title and reason in English;
            // in Bangla the lesson's own translated title and a Bangla reason
            // stand in for them.
            $recommended = Phrasebook::isBangla($this->locale)
                ? Lesson::query()->where('slug', $recommendation->slug)->first()
                : null;

            $steps[] = new StudyStep(
                kind: StudyStep::KIND_LESSON,
                title: $recommended instanceof Lesson ? $this->translatedTitle($recommended) : $recommendation->title,
                detail: Phrasebook::isBangla($this->locale)
                    ? $this->p('coach.recommended_detail', ['organ' => $this->nameOf($recommendation->organ)])
                    : $recommendation->reason,
                href: "/lessons/{$recommendation->slug}",
            );
        }

        foreach (array_slice($weak, 0, 2) as $item) {
            $structure = $item['structure'];
            $organSlug = (string) $structure->organ->slug;

            $steps[] = new StudyStep(
                kind: StudyStep::KIND_EXPLORE,
                title: $this->p('coach.revisit_title', ['name' => $this->nameOf($structure)]),
                detail: $this->p('coach.revisit_detail', ['organ' => $this->nameOf($structure->organ)]),
                href: "/explore/{$organSlug}?structure={$structure->getKey()}",
            );
        }

        if ($weak === []) {
            $organ = $recommendation->organ ?? Organ::query()->published()->orderBy('name')->first();

            if ($organ instanceof Organ) {
                $steps[] = new StudyStep(
                    kind: StudyStep::KIND_EXPLORE,
                    title: $this->p('coach.explore_title', ['organ' => $this->nameOf($organ)]),
                    detail: $this->p('coach.explore_detail'),
                    href: "/explore/{$organ->slug}",
                );
            }
        }

        if ($focusAreas !== []) {
            $steps[] = new StudyStep(
                kind: StudyStep::KIND_REVIEW,
                title: $this->p('coach.review_title'),
                detail: $this->p('coach.review_detail'),
                href: '/review',
            );
        }

        $examOrgan = $focusAreas[0]->name ?? ($recommendation instanceof Recommendation ? $this->nameOf($recommendation->organ) : null);

        $steps[] = new StudyStep(
            kind: StudyStep::KIND_EXAM,
            title: $this->p('coach.exam_title'),
            detail: $examOrgan === null
                ? $this->p('coach.exam_detail')
                : $this->p('coach.exam_detail_organ', ['organ' => $examOrgan]),
            href: '/exams',
        );

        return $steps;
    }

    /**
     * The first unfinished published lesson on the weakest organ in the plan.
     *
     * @param  list<FocusArea>  $focusAreas
     */
    private function lessonFor(User $user, array $focusAreas): ?Lesson
    {
        if ($focusAreas === []) {
            return null;
        }

        $organ = Organ::query()->published()->where('slug', $focusAreas[0]->organSlug)->first();

        if (! $organ instanceof Organ) {
            return null;
        }

        $completed = LessonProgress::query()
            ->where('user_id', $user->getKey())
            ->completed()
            ->pluck('lesson_id')
            ->all();

        return Lesson::query()
            ->published()
            ->where('organ_id', $organ->getKey())
            ->when($completed !== [], static fn ($query) => $query->whereNotIn('id', $completed))
            ->with('organ:id,name')
            ->orderBy('id')
            ->first();
    }

    /**
     * @param  list<FocusArea>  $focusAreas
     * @param  list<StudyStep>  $steps
     * @return list<string>
     */
    private function facts(array $focusAreas, array $steps): array
    {
        $facts = [];

        foreach ($focusAreas as $area) {
            $facts[] = "Weak area: {$area->name} ({$area->masteryPercent}% mastery). {$area->reason}";
        }

        if ($focusAreas === []) {
            $facts[] = 'The student has no recorded answers yet.';
        }

        foreach ($steps as $index => $step) {
            $facts[] = 'Step '.($index + 1).": {$step->title}.";
        }

        return $facts;
    }

    /**
     * @param  list<FocusArea>  $focusAreas
     * @param  list<StudyStep>  $steps
     */
    private function templatedSummary(array $focusAreas, array $steps): string
    {
        $first = $steps[0]->title ?? $this->p('coach.default_first');

        if ($focusAreas === []) {
            return $this->p('coach.summary_new', ['first' => $first]);
        }

        $weakest = $focusAreas[0];
        $others = array_map(static fn (FocusArea $area): string => $area->name, array_slice($focusAreas, 1));

        return $this->p('coach.summary_weak', [
            'name' => $weakest->name,
            'percent' => $weakest->masteryPercent,
            'others' => $others === [] ? '' : $this->p('coach.summary_others', ['list' => Phrasebook::list($others, $this->locale)]),
            'first' => $first,
        ]);
    }

    /**
     * @param  array<string, string|int|float>  $params
     */
    private function p(string $key, array $params = []): string
    {
        return Phrasebook::text($key, $this->locale, $params);
    }

    private function nameOf(Organ|AnatomicalStructure $model): string
    {
        $name = $model->translated('name', $this->locale);

        return is_string($name) && trim($name) !== '' ? $name : (string) $model->name;
    }

    private function translatedTitle(Lesson $lesson): string
    {
        $title = $lesson->translated('title', $this->locale);

        return is_string($title) && trim($title) !== '' ? $title : (string) $lesson->title;
    }
}
