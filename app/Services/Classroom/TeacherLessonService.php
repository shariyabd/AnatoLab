<?php

declare(strict_types=1);

namespace App\Services\Classroom;

use App\Enums\LessonStatus;
use App\Enums\OrganStatus;
use App\Models\Classroom;
use App\Models\Lesson;
use App\Models\Organ;
use App\Models\User;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Database\Eloquent\Collection;

/**
 * Class-scoped lessons: written by a teacher, visible to one class
 * (handover 44).
 *
 * `classroom_id` and `author_id` are set here from typed arguments and never
 * from input, so a request cannot move a lesson into another class or turn a
 * class lesson into a curriculum one. Authorization is the caller's job
 * (the `teach-lesson.*` abilities).
 */
final class TeacherLessonService
{
    public function create(User $teacher, Classroom $classroom, LessonData $data): Lesson
    {
        $lesson = new Lesson($data->attributes());
        $lesson->classroom_id = $classroom->id;
        $lesson->author_id = $teacher->id;
        $lesson->save();

        return $lesson;
    }

    /**
     * `$teacher` is the editor; authorship stays with whoever wrote it.
     */
    public function update(User $teacher, Lesson $lesson, LessonData $data): Lesson
    {
        $lesson->fill($data->attributes());
        $lesson->save();

        return $lesson;
    }

    public function delete(Lesson $lesson): void
    {
        $lesson->delete();
    }

    /**
     * @return Collection<int, Lesson>
     */
    public function lessonsFor(Classroom $classroom): Collection
    {
        return Lesson::query()
            ->where('classroom_id', $classroom->id)
            ->with(['organ', 'author:id,name'])
            ->orderBy('title')
            ->get();
    }

    /**
     * A published class lesson by slug, if this account may read it.
     *
     * The student-side counterpart of LessonService::findPublishedBySlug(),
     * which serves curriculum lessons only. Not cached: the answer depends on
     * the reader.
     */
    public function findPublishedForReader(User $reader, string $slug, string $locale = 'en'): ?Lesson
    {
        $lesson = Lesson::query()
            ->where('slug', $slug)
            ->where('status', LessonStatus::Published)
            ->whereNotNull('classroom_id')
            ->visibleTo($reader)
            ->whereRelation('organ', 'status', OrganStatus::Published)
            ->with(['organ.bodySystem', 'organ.publishedStructures'])
            ->first();

        if ($lesson instanceof Lesson) {
            TranslationPreloader::load($locale, $lesson);
        }

        return $lesson;
    }

    /**
     * Published organs only: a class lesson on a draft organ could never be
     * shown to the class.
     *
     * @return list<array{id: string, name: string}>
     */
    public function organOptions(string $locale = 'en'): array
    {
        return Organ::query()
            ->where('status', OrganStatus::Published)
            ->withTranslations($locale)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(static fn (Organ $organ): array => [
                'id' => (string) $organ->id,
                'name' => (string) ($organ->translated('name', $locale) ?? $organ->name),
            ])
            ->values()
            ->all();
    }
}
