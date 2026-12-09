<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Contracts\LearningContext;
use App\Enums\LessonProgressStatus;
use App\Enums\LessonStatus;
use App\Enums\TopicType;
use App\Enums\TutorIntent;
use App\Models\AnatomicalStructure;
use App\Models\Attempt;
use App\Models\BodySystem;
use App\Models\LearningMastery;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Organ;
use App\Models\User;
use App\Services\AI\Context\PointContext;
use App\Services\AI\Context\PointContextBuilder;
use App\Services\AI\Context\ViewContext;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Database\Eloquent\Builder;

/**
 * Assembles everything the tutor is allowed to know about who is asking and
 * where they are (docs/architecture.md §8.2, PRD §39).
 *
 * Takes the User as an argument rather than reading it from ambient state
 * (invariant 1), and returns scalars rather than models, because a
 * LearningContext is serialised
 * into a prompt and into a queued job — passing an Eloquent model would drag
 * relations, timestamps, and a password hash along with it.
 *
 * It also never carries an answer key: recent mistakes are recorded as the
 * structure that was *confused*, never as the correct one (invariant 4).
 */
final class AIContextBuilder
{
    private readonly PointContextBuilder $points;

    /**
     * Optional so a bare `new AIContextBuilder` keeps working (handover 22).
     */
    public function __construct(?PointContextBuilder $points = null)
    {
        $this->points = $points ?? new PointContextBuilder;
    }

    public function build(
        User $user,
        ?Organ $organ = null,
        ?AnatomicalStructure $structure = null,
        ?string $lessonTitle = null,
        string $locale = 'en',
    ): LearningContext {
        return new LearningContext(
            userId: (int) $user->getKey(),
            educationLevel: $user->education_level->value,
            difficultyPreference: $user->difficulty_preference->value,
            // Names in the student's language (handover 19): they reach the
            // prompt and the offline tutor's sentences.
            organName: $organ instanceof Organ ? $this->nameIn($organ, $locale) : null,
            structureName: $structure instanceof AnatomicalStructure ? $this->nameIn($structure, $locale) : null,
            lessonTitle: $lessonTitle,
            recentMistakes: $this->recentMistakesFor($user, $organ, $locale),
            masteryGaps: $this->masteryGapsFor($user),
        );
    }

    /**
     * The lesson the student is in (handover 22; closes handover 08's SEAM).
     *
     * A slug the client sent is only honoured for a published lesson this
     * student may read — the FormRequest already checked, this re-checks so a
     * queued caller cannot skip it. With no slug, the student's most recently
     * touched in-progress lesson on the organ on screen is used, so the tutor
     * knows the lesson even when the page did not say. Only the title, read
     * from the database, ever reaches a prompt.
     */
    public function lessonFor(User $user, ?string $lessonSlug, ?Organ $organ): ?Lesson
    {
        if ($lessonSlug !== null && $lessonSlug !== '') {
            return Lesson::query()
                ->where('slug', $lessonSlug)
                ->where('status', LessonStatus::Published)
                ->visibleTo($user)
                ->first();
        }

        if (! $organ instanceof Organ) {
            return null;
        }

        $progress = LessonProgress::query()
            ->where('user_id', $user->getKey())
            ->where('status', LessonProgressStatus::InProgress)
            ->whereIn('lesson_id', Lesson::query()
                ->where('organ_id', $organ->getKey())
                ->where('status', LessonStatus::Published)
                ->visibleTo($user)
                ->select('id'))
            ->with('lesson')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        return $progress?->lesson;
    }

    /** The lesson's title in the student's language, else English. */
    public function lessonTitle(?Lesson $lesson, string $locale = 'en'): ?string
    {
        return $this->points->lessonTitle($lesson, $locale);
    }

    /**
     * Point-and-Ask context (handover 22): built beside the frozen
     * LearningContext, never inside it.
     */
    public function pointContext(
        User $user,
        ?Organ $organ = null,
        ?AnatomicalStructure $structure = null,
        ?Lesson $lesson = null,
        ?ViewContext $view = null,
        ?TutorIntent $intent = null,
        string $locale = 'en',
    ): PointContext {
        return $this->points->build(
            user: $user,
            organ: $organ,
            structure: $structure,
            lesson: $lesson,
            view: $view,
            intent: $intent,
            locale: $locale,
        );
    }

    /**
     * The curated notes a structure carries, used to ground an answer while the
     * knowledge base does not exist yet.
     *
     * This is what "grounded in the structure's own curated metadata" means in
     * docs/architecture.md §8.2 — content an editor wrote and published, not
     * whatever the model happens to recall. It stays useful after Handover 11:
     * retrieved passages are added alongside it, not instead of it.
     *
     * @return list<string>
     */
    public function curatedNotesFor(?Organ $organ, ?AnatomicalStructure $structure, string $locale = 'en'): array
    {
        $notes = [];
        $organDescription = $organ?->translated('description', $locale);

        if ($organ instanceof Organ && is_string($organDescription) && trim($organDescription) !== '') {
            $notes[] = $this->nameIn($organ, $locale).": {$organDescription}";
        }

        if (! $structure instanceof AnatomicalStructure) {
            return $notes;
        }

        $name = $this->nameIn($structure, $locale);

        if (is_string($structure->ta_term) && trim($structure->ta_term) !== '') {
            // The Terminologia Anatomica term is the canonical, language
            // independent identity of a structure (docs/project-context.md
            // §2.3). Giving it to the model anchors the answer on the right
            // structure even when the English name is ambiguous — and, in
            // Bangla, ties the translated name to the structure it names.
            $notes[] = $name === $structure->name
                ? "{$structure->name} (Terminologia Anatomica: {$structure->ta_term})"
                : "{$name} = {$structure->name} (Terminologia Anatomica: {$structure->ta_term})";
        }

        foreach (['description' => 'Description', 'function' => 'Function', 'location' => 'Location'] as $field => $label) {
            $value = $structure->translated($field, $locale);

            if (is_string($value) && trim($value) !== '') {
                $notes[] = "{$label} of {$name}: {$value}";
            }
        }

        return $notes;
    }

    private function nameIn(Organ|AnatomicalStructure $model, string $locale): string
    {
        $name = $model->translated('name', $locale);

        return is_string($name) && trim($name) !== '' ? $name : (string) $model->name;
    }

    /**
     * Structures this student recently picked by mistake.
     *
     * The name recorded is the structure the student *selected* on a wrong
     * attempt — the one they confused — and never the structure the question
     * wanted. A student can re-attempt a question, so a tutor that knew the
     * right answer to a past attempt would be one paraphrase away from giving
     * it away (invariant 4). Multiple-choice and short-answer mistakes select
     * no structure and therefore contribute nothing here, by design.
     *
     * Scoped to the organ on screen when there is one, so a heart question is
     * not coloured by a mix-up on the kidney.
     *
     * @return list<string>
     */
    public function recentMistakesFor(User $user, ?Organ $organ = null, string $locale = 'en'): array
    {
        $limit = (int) config('ai.personalisation.recent_mistakes', 5);

        if ($limit < 1) {
            return [];
        }

        $attempts = Attempt::query()
            ->forUser($user)
            ->where('is_correct', false)
            ->whereNotNull('selected_structure_id')
            ->whereHas('selectedStructure', static function (Builder $query) use ($organ): void {
                $query->where('is_published', true);

                if ($organ instanceof Organ) {
                    $query->where('organ_id', $organ->getKey());
                }
            })
            ->with('selectedStructure:id,name')
            ->orderByDesc('id')
            // Over-fetch: several wrong picks of the same structure collapse to
            // one name below, and the prompt wants distinct confusions.
            ->limit($limit * 4)
            ->get();

        TranslationPreloader::load($locale, $attempts->pluck('selectedStructure')->filter()->values());

        $names = [];

        foreach ($attempts as $attempt) {
            $picked = $attempt->selectedStructure;
            $name = $picked instanceof AnatomicalStructure ? $this->nameIn($picked, $locale) : null;

            if (is_string($name) && $name !== '' && ! in_array($name, $names, true)) {
                $names[] = $name;
            }

            if (count($names) >= $limit) {
                break;
            }
        }

        return $names;
    }

    /**
     * Body-system slugs this student scores below target on, weakest first.
     *
     * Read from `learning_mastery`, which MasteryService maintains; only
     * systems the student has actually attempted count — an untouched system is
     * unknown, not weak, and naming it would tell the tutor something false.
     *
     * @return list<string>
     */
    public function masteryGapsFor(User $user): array
    {
        $target = (float) config('ai.personalisation.mastery_target', 60);

        $rows = LearningMastery::query()
            ->forUser($user)
            ->ofType(TopicType::System)
            ->where('attempts', '>', 0)
            ->where('mastery_score', '<', $target)
            ->orderBy('mastery_score')
            ->limit((int) config('ai.personalisation.mastery_gaps', 3))
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $slugs = BodySystem::query()
            ->whereKey($rows->pluck('topic_id')->all())
            ->pluck('slug', 'id');

        $gaps = [];

        foreach ($rows as $row) {
            $slug = $slugs->get($row->topic_id);

            if (is_string($slug) && $slug !== '') {
                $gaps[] = $slug;
            }
        }

        return $gaps;
    }
}
