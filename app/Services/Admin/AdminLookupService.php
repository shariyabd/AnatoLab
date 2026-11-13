<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\QuestionStatus;
use App\Models\AnatomicalStructure;
use App\Models\BodySystem;
use App\Models\Organ;
use App\Models\Question;

/**
 * The read-only lookups the admin screens need: picker options for the edit
 * forms and the dashboard's badge counts.
 *
 * Lives here so the admin controllers stay thin (invariant 7): they delegate
 * every query and only shape the Inertia props. Nothing in this class writes.
 */
final class AdminLookupService
{
    /**
     * Every organ, name-ordered, for a form's organ picker.
     *
     * @return list<array{id: string, name: string}>
     */
    public function organOptions(string $locale = 'en'): array
    {
        return Organ::query()
            ->withTranslations($locale)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(static fn (Organ $organ): array => [
                'id' => (string) $organ->id,
                'name' => self::name($organ->translated('name', $locale), $organ->name),
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /**
     * Every structure, name-ordered, for the question
     * form's "correct structure" picker. The page filters by the chosen organ,
     * so it carries `organId`; `published` lets it flag an answer students
     * cannot yet see (publishing such a question is refused server-side).
     *
     * @return list<array{id: string, name: string, organId: string, published: bool}>
     */
    public function structureOptions(string $locale = 'en'): array
    {
        return AnatomicalStructure::query()
            ->withTranslations($locale)
            ->orderBy('name')
            ->get(['id', 'organ_id', 'name', 'is_published'])
            ->map(static fn (AnatomicalStructure $structure): array => [
                'id' => (string) $structure->id,
                'name' => self::name($structure->translated('name', $locale), $structure->name),
                'organId' => (string) $structure->organ_id,
                'published' => $structure->is_published,
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /**
     * Every body system, name-ordered, for the organ form's system picker.
     *
     * @return list<array{id: string, name: string}>
     */
    public function bodySystemOptions(string $locale = 'en'): array
    {
        return BodySystem::query()
            ->withTranslations($locale)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(static fn (BodySystem $system): array => [
                'id' => (string) $system->id,
                'name' => self::name($system->translated('name', $locale), $system->name),
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /**
     * How many AI-generated questions are waiting for approval.
     *
     * One indexed count for a badge, rather than
     * AssessmentService::paginateReviewQueue(), which would hydrate the rows
     * only to discard all but their number.
     */
    public function questionsAwaitingReviewCount(): int
    {
        return Question::query()
            ->where('status', QuestionStatus::Review)
            ->where('generated_by_ai', true)
            ->count();
    }

    /**
     * The relations the organ edit screen renders, loaded onto the bound model.
     */
    public function loadOrganForEdit(Organ $organ): Organ
    {
        return $organ->loadMissing('bodySystem')->loadCount('structures');
    }

    /**
     * A picker label in the admin's language (handover 19, C3), or the base
     * column when no translation exists.
     */
    private static function name(mixed $translated, string $base): string
    {
        return is_string($translated) && $translated !== '' ? $translated : $base;
    }
}
