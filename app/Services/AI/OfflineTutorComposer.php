<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Contracts\LearningContext;
use App\Contracts\RetrievedChunk;
use App\Enums\StructureRelationType;
use App\Enums\TutorIntent;
use App\Enums\TutorTask;
use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Models\User;
use App\Services\AI\Actions\OfflineActionPlanner;
use App\Services\AI\Offline\ComposedAnswer;
use App\Services\AI\Offline\IntentAnswerer;
use App\Services\AI\Offline\QuestionIntent;
use App\Services\AI\Offline\TextMatcher;
use App\Services\Anatomy\BodyStoryService;
use App\Support\I18n\LocalizedJson;
use App\Support\I18n\TranslationPreloader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The tutor with no language model behind it (handover 18 §2.4), in English
 * and Bangla (handover 19).
 *
 * When the bound provider reports `offline` (NullProvider), AITutorService asks
 * this class for the reply instead of showing placeholder text. Everything it
 * says comes from the database: the structure's curated fields, its published
 * relations, the organ's editorial copy, the organ's own story and conditions
 * (C4), and passages from the knowledge corpus. It never invents a fact, which
 * is the property that makes it safe to ship as the showcase default.
 *
 * In Bangla every fact is read from the translated rows (C3) and every joining
 * sentence comes from the Phrasebook's Bangla templates; untranslated content
 * falls back to English, as it does on every other page. The English corpus is
 * not quoted into a Bangla answer.
 *
 * It reads the question for intent ("where", "function", "what harms you", …)
 * in either language and leads with the fact that answers it. It never reads
 * correctness data: a quiz hint is built from a QuizQuestionContext, which has
 * no field for a key.
 */
final class OfflineTutorComposer
{
    /** Stay well inside ai.limits.max_response_words so the validator never trims Markdown. */
    private const WORD_BUDGET = 170;

    /**
     * Name words too common to identify one structure on their own ("where is
     * the *vein*?"). A distinctive word — "appendix", "medulla", "islets" —
     * still picks out its structure when the student leaves the rest off.
     */
    private const GENERIC_NAME_WORDS = [
        'left', 'right', 'superior', 'inferior', 'middle', 'major', 'minor', 'main', 'proper',
        'common', 'accessory', 'renal', 'hepatic', 'artery', 'arteries', 'veins', 'gland', 'glands',
        'ducts', 'lobes', 'process', 'stratum', 'left', 'main', 'lobe', 'vein', 'duct', 'head', 'body',
        'tail', 'neck',
        // Bangla (handover 19): sides, levels and generic parts.
        'বাম', 'বাঁ', 'ডান', 'ঊর্ধ্ব', 'নিম্ন', 'মধ্য', 'প্রধান', 'ধমনি', 'শিরা', 'নালি', 'গ্রন্থি',
        'খণ্ড', 'অংশ', 'দেহ', 'মাথা', 'লেজ', 'ঘাড়', 'স্তর', 'প্রান্ত', 'শীর্ষ', 'মূল',
    ];

    /**
     * Everyday words a student uses for what the notes call something else.
     * Only used to rank which part of an organ a question is about.
     *
     * @var array<string, list<string>>
     */
    private const EVERYDAY_WORDS = [
        'gut' => ['intestin', 'bowel'],
        'guts' => ['intestin', 'bowel'],
        'belly' => ['abdomen'],
        'tummy' => ['abdomen'],
        'food' => ['digest', 'nutrient'],
        'sugar' => ['glucose'],
        'pee' => ['urine'],
        'wee' => ['urine'],
        'poo' => ['faeces', 'stool'],
        'breathe' => ['air', 'breath'],
        'breathing' => ['air', 'breath'],
        'see' => ['light', 'vision'],
        'sweat' => ['sweat'],
        'touch' => ['pressure', 'touch'],
    ];

    /** The locale of the reply being composed; set at each public entry point. */
    private string $locale = 'en';

    /** The structure the reply being composed is about, once resolved (handover 21). */
    private ?AnatomicalStructure $subject = null;

    public function __construct(
        private readonly TextMatcher $text,
        private readonly QuestionIntent $intent,
        private readonly BodyStoryService $stories,
        private readonly OfflineActionPlanner $planner,
        private readonly IntentAnswerer $intents,
    ) {}

    /**
     * The reply, with the 3D actions the offline planner suggests for its
     * subject (handover 21). The actions are raw: the caller validates them
     * exactly as it validates a model's.
     *
     * @param  bool  $studentAsked  false when the question is the service's own
     *                              default ("Explain X."), so intent is not read into it
     * @param  list<RetrievedChunk>  $sources  already retrieved and cited
     * @param  string  $locale  the reply's language: 'en' or 'bn'
     * @param  TutorIntent|null  $intent  a Point-and-Ask question (handover 22):
     *                                    answered by IntentAnswerer when it can
     * @param  User|null  $user  the student, for health content's audience
     */
    public function compose(
        TutorTask $task,
        string $question,
        bool $studentAsked,
        LearningContext $context,
        ?Organ $organ,
        ?AnatomicalStructure $structure,
        array $sources = [],
        ?QuizQuestionContext $quiz = null,
        string $locale = 'en',
        ?TutorIntent $intent = null,
        ?User $user = null,
    ): ComposedAnswer {
        $this->subject = null;

        // Handover 22: a tapped question about what is selected is answered
        // from that intent's own grounding. Hints never take this path, and
        // nothing grounded to say falls through to the ordinary answer.
        if ($intent instanceof TutorIntent && $intent !== TutorIntent::Free && $task !== TutorTask::Hint) {
            $answered = $this->intents->answer($intent, $organ, $structure, $user, $locale);

            if ($answered instanceof ComposedAnswer) {
                return $answered;
            }
        }

        $composed = $this->composeAnswer($task, $question, $studentAsked, $context, $organ, $structure, $sources, $quiz, $locale);

        return new ComposedAnswer(
            answer: $composed->answer,
            followUps: $composed->followUps,
            actions: $this->planner->plan(
                task: $task,
                question: $question,
                studentAsked: $studentAsked,
                structure: $this->subject,
            ),
        );
    }

    /**
     * @param  bool  $studentAsked  false when the question is the service's own
     *                              default ("Explain X."), so intent is not read into it
     * @param  list<RetrievedChunk>  $sources  already retrieved and cited
     * @param  string  $locale  the reply's language: 'en' or 'bn'
     */
    private function composeAnswer(
        TutorTask $task,
        string $question,
        bool $studentAsked,
        LearningContext $context,
        ?Organ $organ,
        ?AnatomicalStructure $structure,
        array $sources = [],
        ?QuizQuestionContext $quiz = null,
        string $locale = 'en',
    ): ComposedAnswer {
        $this->locale = $locale;

        // Only passages in the reply's language are quoted (handover 19, C8):
        // an English fallback passage in a Bangla answer would put an
        // untranslated paragraph in the middle of the reply.
        $sources = self::quotableIn($sources, $locale);

        if ($task === TutorTask::Hint && $quiz instanceof QuizQuestionContext) {
            return $this->quizHint($quiz, $context);
        }

        [$organ, $structure] = $this->subjectFrom($question, $organ, $structure, $locale);
        $this->subject = $structure;
        // Intent is read with the subject's own name taken out: "মহাধমনি
        // কোথায়?" names a *ধমনি* but asks where, not about blood supply.
        $intents = $studentAsked ? $this->intent->detect($this->withoutSubjectNames($question, $organ, $structure)) : [];

        // "What harms you?", "how do you talk to the brain?": the organ's own
        // story answers these, whichever of its parts is selected.
        if ($studentAsked && $task === TutorTask::Ask) {
            $story = $this->storyAnswer($intents, $question, $organ ?? $structure?->organ, $structure);

            if ($story instanceof ComposedAnswer) {
                return $story;
            }
        }

        // Story intents the story could not answer fall through to the rest.
        $intents = array_values(array_diff($intents, QuestionIntent::STORY_INTENTS));

        // "What is the difference between the cortex and the medulla?" names a
        // second part of the same organ: answer about the first, compare the other.
        $compare = null;

        if ($studentAsked && $task === TutorTask::Ask && $structure instanceof AnatomicalStructure) {
            foreach ($this->structuresNamedIn($question, $organ) as $named) {
                if ($named->getKey() !== $structure->getKey() && $named->organ_id === $structure->organ_id) {
                    $compare = $named;
                    break;
                }
            }
        }

        // From here on the question is only used to rank wording, and the
        // service's own default ("Explain X.") has none of the student's.
        $question = $studentAsked ? $question : '';

        if ($structure instanceof AnatomicalStructure) {
            $related = $this->relatedTo($structure);

            return match ($task) {
                TutorTask::Hint => $this->structureHint($structure, $related, $context),
                TutorTask::Explain => $this->explainStructure($structure, $organ, $related, $sources, $question),
                TutorTask::Ask => $this->answerAboutStructure($structure, $related, $intents, $sources, $question, $context, $compare),
            };
        }

        if ($organ instanceof Organ) {
            $parts = $this->partsOf($organ);

            return match ($task) {
                TutorTask::Hint => $this->organHint($organ, $parts),
                default => $this->answerAboutOrgan(
                    $organ,
                    $parts,
                    $intents,
                    $sources,
                    $question,
                    $question === '' ? [] : $this->partsAnswering($question, $organ),
                ),
            };
        }

        return $this->answerWithoutSubject($sources, $question);
    }

    /*
    |---------------------------------------------------------------------------
    | The organ's story (handover 19, C4)
    |---------------------------------------------------------------------------
    */

    /**
     * An answer from the organ's story or conditions, or null when the
     * question is not one they answer (or nobody has written them yet).
     *
     * @param  list<string>  $intents
     */
    private function storyAnswer(array $intents, string $question, ?Organ $organ, ?AnatomicalStructure $structure): ?ComposedAnswer
    {
        if (! $organ instanceof Organ || $intents === []) {
            return null;
        }

        $wanted = null;

        foreach ($intents as $intent) {
            // "How does it work?" about a selected part is a function question
            // about that part, not the organ's story.
            if ($intent === QuestionIntent::WORKS && $structure instanceof AnatomicalStructure) {
                continue;
            }

            if (in_array($intent, QuestionIntent::STORY_INTENTS, true) || $intent === QuestionIntent::CLINICAL) {
                $wanted = $intent;
                break;
            }

            // A more specific non-story ask ("where", "blood supply") leads.
            return null;
        }

        if ($wanted === null) {
            return null;
        }

        $body = $this->stories->forOrgan($organ, $this->locale);
        $story = $body->story;
        $conditions = $body->conditions;

        return match ($wanted) {
            QuestionIntent::COMMUNICATION => $story instanceof OrganStory ? $this->communicationAnswer($organ, $story, $question) : null,
            QuestionIntent::HARMS => $story instanceof OrganStory ? $this->harmsAnswer($organ, $story, $conditions) : null,
            QuestionIntent::NEEDS => $story instanceof OrganStory ? $this->needsAnswer($organ, $story) : null,
            QuestionIntent::WORKS => $story instanceof OrganStory ? $this->worksAnswer($organ, $story) : null,
            default => $conditions->isNotEmpty() ? $this->conditionsAnswer($organ, $conditions) : null,
        };
    }

    private function communicationAnswer(Organ $organ, OrganStory $story, string $question): ?ComposedAnswer
    {
        $links = $this->storyItems($story, 'communication');

        if ($links === []) {
            return null;
        }

        $organName = $this->nameOf($organ);
        $english = $story->communication;

        // "…with the brain?": keep the links to the partner the student named,
        // matched in either language.
        $named = [];
        $lower = mb_strtolower($question);

        foreach ($links as $index => $link) {
            $candidates = [(string) ($link['partner'] ?? ''), (string) ($english[$index]['partner'] ?? '')];

            foreach ($candidates as $candidate) {
                if ($candidate !== '' && $this->questionMentions($lower, $candidate)) {
                    $named[] = $link;
                    break;
                }
            }
        }

        $shown = $named !== [] ? $named : $links;
        $heading = $named !== []
            ? $this->p('tutor.story_communication_with', ['organ' => $organName, 'partner' => (string) $named[0]['partner']])
            : $this->p('tutor.story_communication', ['organ' => $organName]);

        $lines = [];

        foreach (array_slice($shown, 0, 5) as $link) {
            $channel = (string) ($link['channel'] ?? '');
            $via = in_array($channel, ['nerve', 'hormone', 'blood', 'lymph', 'mechanical'], true)
                ? ' · *'.$this->p("tutor.channel_{$channel}").'*'
                : '';

            $lines[] = '- **'.$link['partner'].'**'.$via.': '.$link['message'];
        }

        return new ComposedAnswer(
            answer: $this->assemble([$heading."\n".implode("\n", $lines)]),
            followUps: $this->storyFollowUps($organName, ['harms', 'needs', 'works']),
        );
    }

    /**
     * @param  Collection<int, OrganCondition>  $conditions
     */
    private function harmsAnswer(Organ $organ, OrganStory $story, Collection $conditions): ?ComposedAnswer
    {
        $harms = $this->storyItems($story, 'harms');

        if ($harms === []) {
            return null;
        }

        $organName = $this->nameOf($organ);
        $blocks = [$this->p('tutor.story_harms', ['organ' => $organName])."\n".$this->titledBullets($harms, 5)];

        if ($conditions->isNotEmpty()) {
            $names = $conditions->take(3)
                ->map(fn (OrganCondition $condition): string => '**'.$this->translatedString($condition, 'name').'**')
                ->values()
                ->all();

            $blocks[] = $this->p('tutor.story_harms_conditions', ['list' => Phrasebook::list($names, $this->locale)]);
        }

        return new ComposedAnswer(
            answer: $this->assemble($blocks),
            followUps: $this->storyFollowUps($organName, ['needs', $conditions->isNotEmpty() ? 'conditions' : 'works', 'communicate']),
        );
    }

    private function needsAnswer(Organ $organ, OrganStory $story): ?ComposedAnswer
    {
        $needs = $this->storyItems($story, 'needs');

        if ($needs === []) {
            return null;
        }

        $organName = $this->nameOf($organ);

        return new ComposedAnswer(
            answer: $this->assemble([$this->p('tutor.story_needs', ['organ' => $organName])."\n".$this->titledBullets($needs, 5)]),
            followUps: $this->storyFollowUps($organName, ['harms', 'works', 'communicate']),
        );
    }

    private function worksAnswer(Organ $organ, OrganStory $story): ?ComposedAnswer
    {
        $how = $this->translatedString($story, 'how_it_works');

        if (trim($how) === '') {
            return null;
        }

        $organName = $this->nameOf($organ);
        $blocks = [$this->p('tutor.story_works', ['organ' => $organName]), $this->sentences($how, 3)];

        $numbers = [];

        foreach (array_slice($this->storyItems($story, 'daily_numbers'), 0, 3) as $row) {
            if (is_string($row['label'] ?? null) && is_scalar($row['value'] ?? null)) {
                $numbers[] = "- **{$row['label']}:** {$row['value']}";
            }
        }

        if ($numbers !== []) {
            $blocks[] = implode("\n", $numbers);
        }

        return new ComposedAnswer(
            answer: $this->assemble($blocks),
            followUps: $this->storyFollowUps($organName, ['communicate', 'needs', 'harms']),
        );
    }

    /**
     * @param  Collection<int, OrganCondition>  $conditions
     */
    private function conditionsAnswer(Organ $organ, Collection $conditions): ComposedAnswer
    {
        $organName = $this->nameOf($organ);
        $lines = [];

        foreach ($conditions->take(4) as $condition) {
            $lines[] = '- **'.$this->translatedString($condition, 'name').':** '
                .$this->text->firstSentence($this->translatedString($condition, 'summary'), 220);
        }

        return new ComposedAnswer(
            answer: $this->assemble([
                $this->p('tutor.story_conditions', ['organ' => $organName])."\n".implode("\n", $lines),
                $this->p('tutor.story_conditions_note'),
            ]),
            followUps: $this->storyFollowUps($organName, ['harms', 'needs', 'works']),
        );
    }

    /**
     * A story list field in this locale — prose from the translation, icons,
     * channels and slugs always from the English row.
     *
     * @return list<array<string, mixed>>
     */
    private function storyItems(OrganStory $story, string $field): array
    {
        $value = LocalizedJson::field($story, $field, $this->locale);

        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, static fn (mixed $item): bool => is_array($item)));
    }

    /**
     * "- **Title:** detail" lines.
     *
     * @param  list<array<string, mixed>>  $items
     */
    private function titledBullets(array $items, int $limit): string
    {
        $lines = [];

        foreach (array_slice($items, 0, $limit) as $item) {
            $title = is_string($item['title'] ?? null) ? $item['title'] : '';
            $detail = is_string($item['detail'] ?? null) ? $item['detail'] : '';

            if ($title !== '') {
                $lines[] = "- **{$title}:** {$detail}";
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  list<string>  $kinds  communicate|harms|needs|works|conditions
     * @return list<string>
     */
    private function storyFollowUps(string $organName, array $kinds): array
    {
        return array_slice(array_map(
            fn (string $kind): string => $this->p("follow.{$kind}", ['organ' => $organName]),
            $kinds,
        ), 0, 3);
    }

    /*
    |---------------------------------------------------------------------------
    | Structures
    |---------------------------------------------------------------------------
    */

    /**
     * @param  Collection<int, AnatomicalStructure>  $related
     * @param  list<string>  $intents
     * @param  list<RetrievedChunk>  $sources
     */
    private function answerAboutStructure(
        AnatomicalStructure $structure,
        Collection $related,
        array $intents,
        array $sources,
        string $question,
        LearningContext $context,
        ?AnatomicalStructure $compare = null,
    ): ComposedAnswer {
        $name = $this->nameOf($structure);
        $description = $this->field($structure, 'description');
        $functionText = $this->field($structure, 'function');
        $location = $this->field($structure, 'location');

        $primary = $intents[0] ?? 'define';
        $blocks = [$this->titleLine($structure)];
        $used = [];

        // A curated sentence that answers the question's own words beats the
        // generic fact for its intent; name, relation, blood and clinical
        // questions have better-targeted leads of their own.
        $matched = in_array($primary, ['name', 'relation', 'blood', 'clinical'], true)
            ? null
            : $this->curatedMatch($structure, $question);

        $lead = $matched !== null ? $this->p('tutor.in_short', ['text' => $matched]) : match ($primary) {
            'location' => $location !== null
                ? $this->p('tutor.where_it_is', ['text' => $location])
                : null,
            'relation' => $related->isNotEmpty()
                ? $this->p('tutor.how_connects', ['name' => $name, 'text' => $this->lowerFirst($this->relationSentence($related))])
                : null,
            'name' => $this->nameLead($structure),
            'blood', 'clinical' => $this->excerptLead($sources, $question, $this->sourceName($structure)),
            'function' => $functionText !== null
                ? $this->p('tutor.what_it_does', ['text' => $functionText])
                : null,
            default => $description !== null
                ? $this->text->firstSentence($description, 260)
                : null,
        };

        if ($lead === null && in_array($primary, ['blood', 'clinical'], true)) {
            $lead = $this->p('tutor.notes_silent', ['name' => $name]);
        }

        if ($lead !== null) {
            $blocks[] = $lead;
            $used[] = $matched !== null ? 'matched' : $primary;
        }

        if ($compare instanceof AnatomicalStructure) {
            $blocks[] = $this->comparisonBlock($compare);
        }

        $facts = [];
        $function = $functionText !== null ? $this->text->firstSentence($functionText, 220) : null;

        // A curated match that already *is* the function sentence is not
        // repeated as a bullet straight underneath it.
        if (! in_array('function', $used, true) && $function !== null
            && ($lead === null || ! str_contains($lead, rtrim($function, '.…।')))) {
            $facts[] = $this->p('tutor.bullet_function', ['text' => $function]);
        }

        if (! in_array('location', $used, true) && $location !== null) {
            $facts[] = $this->p('tutor.bullet_location', ['text' => $this->text->firstSentence($location, 180)]);
        }

        if (! in_array('relation', $used, true) && $related->isNotEmpty()) {
            $facts[] = $this->p('tutor.bullet_connections', ['text' => $this->lowerFirst($this->relationSentence($related, 3))]);
        }

        if ($facts !== []) {
            $blocks[] = implode("\n", $facts);
        }

        if (! in_array('blood', $used, true) && ! in_array('clinical', $used, true)) {
            $excerpt = $this->excerptBlock($sources, $question, $this->sourceName($structure));

            if ($excerpt !== null) {
                $blocks[] = $excerpt;
            }
        }

        $mistake = $this->mistakeNudge($context, $structure);

        if ($mistake !== null) {
            $blocks[] = $mistake;
        }

        $followUps = $this->structureFollowUps($structure, $related, $used === [] ? ['define'] : $used);

        if ($compare instanceof AnatomicalStructure) {
            $followUps = array_slice(array_values(array_unique([
                $this->p('follow.what_does', ['name' => $this->nameOf($compare)]),
                ...$followUps,
            ])), 0, 3);
        }

        return new ComposedAnswer(answer: $this->assemble($blocks), followUps: $followUps);
    }

    /**
     * Two short facts about the other structure a comparison question names.
     */
    private function comparisonBlock(AnatomicalStructure $other): string
    {
        $parts = [];
        $description = $this->field($other, 'description');
        $function = $this->field($other, 'function');

        if ($description !== null) {
            $parts[] = $this->text->firstSentence($description, 200);
        }

        if ($function !== null) {
            $parts[] = $this->p('tutor.its_job', ['text' => $this->lowerFirst($this->text->firstSentence($function, 200))]);
        }

        return $parts === []
            ? $this->p('tutor.compare_empty', ['name' => $this->nameOf($other)])
            : $this->p('tutor.compare', ['name' => $this->nameOf($other), 'text' => implode(' ', $parts)]);
    }

    /**
     * @param  Collection<int, AnatomicalStructure>  $related
     * @param  list<RetrievedChunk>  $sources
     */
    private function explainStructure(
        AnatomicalStructure $structure,
        ?Organ $organ,
        Collection $related,
        array $sources,
        string $question,
    ): ComposedAnswer {
        $blocks = [$this->titleLine($structure)];
        $description = $this->field($structure, 'description');
        $function = $this->field($structure, 'function');
        $location = $this->field($structure, 'location');

        if ($description !== null) {
            $blocks[] = $this->sentences($description, 2);
        }

        $facts = [];

        if ($function !== null) {
            $facts[] = $this->p('tutor.explain_does', ['text' => $this->text->firstSentence($function, 220)]);
        }

        if ($location !== null) {
            $facts[] = $this->p('tutor.explain_where', ['text' => $this->text->firstSentence($location, 180)]);
        }

        if ($related->isNotEmpty()) {
            $facts[] = $this->p('tutor.explain_connects', ['text' => $this->lowerFirst($this->relationSentence($related, 3))]);
        }

        if ($organ instanceof Organ) {
            $facts[] = $this->p('tutor.explain_part_of', ['organ' => $this->nameOf($organ)]);
        }

        if ($facts !== []) {
            $blocks[] = implode("\n", $facts);
        }

        $excerpt = $this->excerptBlock($sources, $question, $this->sourceName($structure));

        if ($excerpt !== null) {
            $blocks[] = $excerpt;
        }

        return new ComposedAnswer(
            answer: $this->assemble($blocks),
            followUps: $this->structureFollowUps($structure, $related, ['define', 'function', 'location']),
        );
    }

    /**
     * A nudge, not an answer: point at where to look and end on a question.
     *
     * @param  Collection<int, AnatomicalStructure>  $related
     */
    private function structureHint(AnatomicalStructure $structure, Collection $related, LearningContext $context): ComposedAnswer
    {
        $blocks = [];
        $name = $this->nameOf($structure);
        $location = $this->field($structure, 'location');

        $blocks[] = $location !== null
            ? $this->p('tutor.hint_where', ['text' => $this->lowerFirst($this->text->firstSentence($location, 160))])
            : $this->p('tutor.hint_shape', ['name' => $name]);

        if ($related->isNotEmpty()) {
            $names = $related->take(2)->map(fn (AnatomicalStructure $item): string => '**'.$this->nameOf($item).'**')->values()->all();
            $blocks[] = $this->p('tutor.hint_neighbours', [
                'names' => $this->bangla() ? BanglaText::list($names) : implode(' and ', $names),
            ]);
        } else {
            $blocks[] = $this->p('tutor.hint_job', ['name' => $name]);
        }

        $mistake = $this->mistakeNudge($context, $structure);

        if ($mistake !== null) {
            $blocks[] = $mistake;
        }

        return new ComposedAnswer(
            answer: $this->assemble($blocks),
            followUps: [$this->p('follow.what_does', ['name' => $name]), $this->whereIs($name)],
        );
    }

    /*
    |---------------------------------------------------------------------------
    | Organs
    |---------------------------------------------------------------------------
    */

    /**
     * @param  Collection<int, AnatomicalStructure>  $parts
     * @param  list<string>  $intents
     * @param  list<RetrievedChunk>  $sources
     * @param  list<AnatomicalStructure>  $answering  parts whose job the question describes
     */
    private function answerAboutOrgan(
        Organ $organ,
        Collection $parts,
        array $intents,
        array $sources,
        string $question,
        array $answering = [],
    ): ComposedAnswer {
        $primary = $intents[0] ?? 'define';
        $organName = $this->nameOf($organ);
        $blocks = ["**{$organName}**".($this->filled($organ->scientific_name) && $organ->scientific_name !== $organName
            ? " · *{$organ->scientific_name}*"
            : '')];

        // The question describes a part's job without naming it ("how does
        // blood get to the liver from the gut?"): that part is the answer.
        if (count($answering) === 1) {
            $blocks[] = $this->p('tutor.part_that_does', [
                'name' => $this->nameOf($answering[0]),
                'text' => $this->text->firstSentence($this->jobOf($answering[0]), 240),
            ]);
        } elseif ($answering !== []) {
            $lines = array_map(
                fn (AnatomicalStructure $item): string => '- **'.$this->nameOf($item).':** '
                    .$this->text->firstSentence($this->jobOf($item), 200),
                $answering,
            );
            $blocks[] = $this->p('tutor.parts_that_do')."\n".implode("\n", $lines);
        }

        $excerpt = $this->excerptBlock($sources, $question, $this->sourceName($organ));

        // Words of the student's own beyond the organ's name ("what is *bile*
        // made of?") are a specific question the reference answers better
        // than the organ's one-line description.
        $specific = array_diff(
            $this->text->keywords($question),
            $this->text->keywords($organ->name),
            $this->text->keywords($this->nameOf($organ)),
        ) !== [];
        $medical = $this->field($organ, 'medical_importance');

        if ($excerpt !== null && ($specific || in_array($primary, ['blood', 'clinical', 'location', 'function', 'relation'], true))) {
            // The reference guide answers organ-level "where/why/blood" questions
            // better than a one-line description can, so it leads.
            $blocks[] = $excerpt;
            $excerpt = null;
        } elseif ($primary === 'clinical' && $medical !== null) {
            $blocks[] = $this->p('tutor.why_medical', ['text' => $this->sentences($medical, 2)]);
        }

        $intro = $this->field($organ, 'tagline') ?? $this->field($organ, 'description') ?? '';

        if (trim($intro) !== '') {
            $blocks[] = $this->sentences($intro, 2);
        }

        $facts = [];
        $keyFacts = LocalizedJson::field($organ, 'key_facts', $this->locale);

        foreach (array_slice(is_array($keyFacts) ? $keyFacts : [], 0, 3) as $fact) {
            if (is_array($fact) && is_string($fact['label'] ?? null) && is_scalar($fact['value'] ?? null)) {
                $facts[] = "- **{$fact['label']}:** {$fact['value']}";
            }
        }

        if ($parts->isNotEmpty()) {
            $names = $parts->take(5)->map(fn (AnatomicalStructure $part): string => $this->nameOf($part))->values()->all();
            $facts[] = $this->p('tutor.parts_to_explore', ['list' => implode(', ', $names)]);
        }

        if ($facts !== []) {
            $blocks[] = implode("\n", $facts);
        }

        $didYouKnow = $this->field($organ, 'did_you_know');

        if ($excerpt !== null) {
            $blocks[] = $excerpt;
        } elseif ($primary !== 'clinical' && $didYouKnow !== null) {
            $blocks[] = $this->p('tutor.did_you_know', ['text' => $this->sentences($didYouKnow, 2)]);
        }

        $followUps = [];

        foreach ($answering as $item) {
            $followUps[] = $this->whereIs($this->nameOf($item));
        }

        foreach ($parts->take(2) as $item) {
            $followUps[] = $this->p('follow.what_does', ['name' => $this->nameOf($item)]);
        }

        $followUps[] = $this->whereIs($organName);

        return new ComposedAnswer(answer: $this->assemble($blocks), followUps: array_slice(array_values(array_unique($followUps)), 0, 3));
    }

    /**
     * @param  Collection<int, AnatomicalStructure>  $parts
     */
    private function organHint(Organ $organ, Collection $parts): ComposedAnswer
    {
        $organName = $this->nameOf($organ);

        if ($parts->isEmpty()) {
            return new ComposedAnswer(answer: $this->p('tutor.organ_hint_empty', ['organ' => $organName]));
        }

        $names = $parts->take(3)->map(fn (AnatomicalStructure $part): string => '**'.$this->nameOf($part).'**')->values()->all();

        return new ComposedAnswer(
            answer: $this->p('tutor.organ_hint', [
                'organ' => $organName,
                'count' => $parts->count(),
                'names' => implode(', ', $names),
            ]),
            followUps: [$this->p('follow.what_does', ['name' => $this->nameOf($parts->first())])],
        );
    }

    /*
    |---------------------------------------------------------------------------
    | Quiz hints and the no-subject case
    |---------------------------------------------------------------------------
    */

    /**
     * A strategy for the question on screen. Built only from what the student
     * already sees — never from the corpus, which could state the answer.
     */
    private function quizHint(QuizQuestionContext $quiz, LearningContext $context): ComposedAnswer
    {
        $keywords = array_slice($this->text->keywords($quiz->stem), 0, 3);
        $blocks = [];

        $blocks[] = $this->filled($quiz->authoredHint)
            ? $this->p('tutor.quiz_authored', ['hint' => (string) $quiz->authoredHint])
            : $this->p('tutor.quiz_slow');

        if ($keywords !== []) {
            $blocks[] = $this->p('tutor.quiz_keywords', [
                'words' => implode(', ', array_map(static fn (string $word): string => "**{$word}**", $keywords)),
            ]);
        }

        $strategy = match ($quiz->type) {
            'mcq' => [$this->p('tutor.quiz_mcq_1'), $this->p('tutor.quiz_mcq_2')],
            'spatial' => [$this->p('tutor.quiz_spatial_1'), $this->p('tutor.quiz_spatial_2')],
            default => [$this->p('tutor.quiz_short_1'), $this->p('tutor.quiz_short_2')],
        };

        $blocks[] = implode("\n", $strategy);

        if ($context->recentMistakes !== [] && $quiz->type === 'spatial') {
            $blocks[] = $this->p('tutor.quiz_careful', ['name' => $context->recentMistakes[0]]);
        }

        $blocks[] = $keywords === []
            ? $this->p('tutor.quiz_rule_out')
            : $this->p('tutor.quiz_fits', ['word' => $keywords[0]]);

        return new ComposedAnswer(answer: $this->assemble($blocks));
    }

    /**
     * @param  list<RetrievedChunk>  $sources
     */
    private function answerWithoutSubject(array $sources, string $question): ComposedAnswer
    {
        $excerpt = $this->excerptBlock($sources, $question, null, 3);

        if ($excerpt !== null) {
            return new ComposedAnswer(
                answer: $this->assemble([$excerpt, $this->p('tutor.select_more')]),
            );
        }

        $exampleStructure = AnatomicalStructure::query()->published()->orderBy('difficulty')->orderBy('id')->first();
        $example = $exampleStructure instanceof AnatomicalStructure ? $this->nameOf($exampleStructure) : null;
        $exampleQuestion = $example === null ? null : $this->p('follow.what_does', ['name' => $example]);

        return new ComposedAnswer(
            answer: $this->assemble([
                $this->p('tutor.no_match'),
                $exampleQuestion === null
                    ? $this->p('tutor.try_selecting')
                    : $this->p('tutor.try_selecting_example', ['example' => $exampleQuestion]),
            ]),
            followUps: $example === null ? [] : [$exampleQuestion, $this->whereIs($example)],
        );
    }

    /*
    |---------------------------------------------------------------------------
    | Helpers
    |---------------------------------------------------------------------------
    */

    /**
     * Narrow the subject from the question itself: on the heart, "what does the
     * aorta do?" is about the aorta whatever is selected; with nothing on
     * screen, "where is the liver?" (or "যকৃৎ কোথায়?") is about the liver.
     *
     * @return array{0: ?Organ, 1: ?AnatomicalStructure}
     */
    public function subjectFrom(string $question, ?Organ $organ, ?AnatomicalStructure $structure, ?string $locale = null): array
    {
        if ($locale !== null) {
            $this->locale = $locale;
        }

        $named = $this->structuresNamedIn($question, $organ);

        if ($named !== []) {
            // The selected part stays the subject when the question names it
            // too ("the cortex vs the medulla" with the cortex selected).
            foreach ($named as $candidate) {
                if ($structure instanceof AnatomicalStructure && $candidate->getKey() === $structure->getKey()) {
                    return [$candidate->organ ?? $organ, $candidate];
                }
            }

            return [$named[0]->organ ?? $organ, $named[0]];
        }

        if ($structure instanceof AnatomicalStructure || $organ instanceof Organ) {
            return [$organ, $structure];
        }

        $lower = mb_strtolower($question);
        $organs = Organ::query()->published()->orderByDesc('id')->get();
        TranslationPreloader::load($this->locale, $organs);

        // The organ named first is the subject: "how does the stomach talk to
        // the brain?" is about the stomach.
        $best = null;
        $bestAt = PHP_INT_MAX;

        foreach ($organs as $candidate) {
            foreach (array_unique([$candidate->name, $this->nameOf($candidate)]) as $label) {
                $at = $this->positionIn($lower, $label);

                if ($at !== null && $at < $bestAt) {
                    $best = $candidate;
                    $bestAt = $at;
                }
            }
        }

        return [$best, null];
    }

    /**
     * Published structures the question names, best match first.
     *
     * A full name wins, longest first ("left main bronchus" over "bronchus").
     * Failing that, a distinctive word of a name that belongs to exactly one
     * candidate — "where is the appendix?" means the Vermiform Appendix, and
     * "cortex" on the kidneys means the Renal Cortex — in question order. The
     * Bangla name counts as well as the English one.
     *
     * @return list<AnatomicalStructure>
     */
    private function structuresNamedIn(string $question, ?Organ $organ): array
    {
        $lower = mb_strtolower($question);

        $candidates = AnatomicalStructure::query()
            ->published()
            ->when($organ instanceof Organ, static fn ($query) => $query->where('organ_id', $organ?->getKey()))
            ->with('organ')
            ->get(['id', 'organ_id', 'slug', 'ta_term', 'name', 'description', 'function', 'location', 'difficulty', 'is_published']);

        TranslationPreloader::load($this->locale, $candidates);

        $full = [];

        foreach ($candidates as $candidate) {
            foreach (array_unique([$candidate->name, $this->nameOf($candidate)]) as $label) {
                if (mb_strlen($label) >= (BanglaText::isBangla($label) ? 2 : 4) && $this->positionIn($lower, $label) !== null) {
                    $full[] = ['length' => mb_strlen($label), 'structure' => $candidate];
                    break;
                }
            }
        }

        if ($full !== []) {
            usort($full, static fn (array $a, array $b): int => $b['length'] <=> $a['length']);

            return array_map(static fn (array $hit): AnatomicalStructure => $hit['structure'], $full);
        }

        $organRows = Organ::query()->get(['id', 'name']);
        TranslationPreloader::load($this->locale, $organRows);

        $organWords = $organRows
            ->flatMap(fn (Organ $row): array => [
                ...$this->text->keywords($row->name),
                ...$this->text->keywords($this->nameOf($row)),
            ])
            ->all();

        /** @var array<string, list<AnatomicalStructure>> $owners */
        $owners = [];

        foreach ($candidates as $candidate) {
            $words = array_unique([
                ...$this->text->keywords($candidate->name),
                ...$this->text->keywords($this->nameOf($candidate)),
            ]);

            foreach ($words as $word) {
                $bangla = BanglaText::isBangla($word);

                if (mb_strlen($word) < ($bangla ? 3 : 4) || in_array($word, self::GENERIC_NAME_WORDS, true)) {
                    continue;
                }

                // "heart" in "Apex of the Heart" names the organ, not the apex.
                foreach ($organWords as $organWord) {
                    if (str_starts_with($word, rtrim($organWord, 's')) || str_starts_with($organWord, $word)) {
                        continue 2;
                    }
                }

                if (! in_array($candidate, $owners[$word] ?? [], true)) {
                    $owners[$word][] = $candidate;
                }
            }
        }

        $found = [];

        foreach ($owners as $word => $owned) {
            if (count($owned) !== 1) {
                continue;
            }

            $word = (string) $word;
            $at = BanglaText::isBangla($word)
                ? $this->positionIn($lower, $word)
                : (preg_match('/\b'.preg_quote($word, '/').'(?:s|es)?\b/u', $lower, $match, PREG_OFFSET_CAPTURE) === 1 ? $match[0][1] : null);

            if ($at !== null) {
                $found[$owned[0]->getKey()] ??= ['at' => $at, 'structure' => $owned[0]];
            }
        }

        uasort($found, static fn (array $a, array $b): int => $a['at'] <=> $b['at']);

        return array_values(array_map(static fn (array $hit): AnatomicalStructure => $hit['structure'], $found));
    }

    /**
     * Where a name occurs in the lower-cased question, or null.
     *
     * English matches on word boundaries. Bangla matches as a substring: a
     * Bangla name carries its case ending ("পাকস্থলীর", "নিলয়ে") and PCRE's
     * word boundary does not see the edge of a word ending in a vowel sign.
     */
    private function positionIn(string $lowerQuestion, string $name): ?int
    {
        $needle = mb_strtolower(trim($name));

        if ($needle === '') {
            return null;
        }

        if (BanglaText::isBangla($needle)) {
            $at = mb_strpos($lowerQuestion, $needle);

            return $at === false ? null : $at;
        }

        return preg_match('/\b'.preg_quote($needle, '/').'\b/u', $lowerQuestion, $match, PREG_OFFSET_CAPTURE) === 1
            ? $match[0][1]
            : null;
    }

    /**
     * The question with the resolved subject's names (both languages) blanked.
     */
    private function withoutSubjectNames(string $question, ?Organ $organ, ?AnatomicalStructure $structure): string
    {
        $text = mb_strtolower($question);

        foreach ([$structure, $organ] as $model) {
            if ($model === null) {
                continue;
            }

            foreach (array_unique([mb_strtolower($model->name), mb_strtolower($this->nameOf($model))]) as $name) {
                if (mb_strlen($name) >= 2) {
                    $text = str_replace($name, ' ', $text);
                }
            }
        }

        return $text;
    }

    private function questionMentions(string $lowerQuestion, string $phrase): bool
    {
        if ($this->positionIn($lowerQuestion, $phrase) !== null) {
            return true;
        }

        // "brain" also finds "the brain's"; a Bangla stem finds its endings.
        foreach ($this->text->keywords($phrase) as $word) {
            if (mb_strlen($word) >= 4 && $this->positionIn($lowerQuestion, $word) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * The part (or two tied parts) of an organ whose curated text answers a
     * question that does not name it; empty when nothing stands out.
     *
     * @return list<AnatomicalStructure>
     */
    private function partsAnswering(string $question, Organ $organ): array
    {
        $keywords = array_values(array_diff(
            $this->text->keywords($question),
            $this->text->keywords($organ->name),
            $this->text->keywords($this->nameOf($organ)),
            [mb_strtolower(rtrim($organ->name, 's'))],
        ));

        foreach ($keywords as $word) {
            foreach (self::EVERYDAY_WORDS[$word] ?? [] as $synonym) {
                $keywords[] = $synonym;
            }
        }

        $keywords = array_values(array_unique($keywords));

        if (count($keywords) < 2) {
            return [];
        }

        $scored = [];
        $parts = $organ->publishedStructures()->get(['id', 'organ_id', 'name', 'description', 'function']);
        TranslationPreloader::load($this->locale, $parts);

        foreach ($parts as $part) {
            // The function says what a part is *for*, which is what a question
            // that describes a job without naming the part is asking about.
            $score = 2 * $this->text->score((string) $this->field($part, 'function'), $keywords)
                + $this->text->score((string) $this->field($part, 'description'), $keywords);

            if ($score >= 3) {
                $scored[] = ['score' => $score, 'part' => $part];
            }
        }

        if ($scored === []) {
            return [];
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        $top = array_values(array_filter($scored, static fn (array $row): bool => $row['score'] === $scored[0]['score']));

        // Three or more level parts means the words were too general to choose.
        return count($top) > 2 ? [] : array_map(static fn (array $row): AnatomicalStructure => $row['part'], $top);
    }

    /**
     * @return Collection<int, AnatomicalStructure>
     */
    private function relatedTo(AnatomicalStructure $structure): Collection
    {
        $related = $structure->publishedRelatedStructures()
            ->orderBy('anatomical_structures.name')
            ->get(['anatomical_structures.id', 'anatomical_structures.name']);

        TranslationPreloader::load($this->locale, $related);

        return $related;
    }

    /**
     * @return Collection<int, AnatomicalStructure>
     */
    private function partsOf(Organ $organ): Collection
    {
        $parts = $organ->publishedStructures()->get(['id', 'organ_id', 'name', 'difficulty']);
        TranslationPreloader::load($this->locale, $parts);

        return $parts;
    }

    /**
     * "flows into **Aorta**; sits next to **Right Ventricle**".
     *
     * @param  Collection<int, AnatomicalStructure>  $related
     */
    private function relationSentence(Collection $related, int $limit = 4): string
    {
        $phrases = [];

        foreach ($related->take($limit) as $item) {
            $pivot = $item->getRelation('pivot');
            $type = StructureRelationType::tryFrom((string) ($pivot?->getAttribute('relation_type') ?? ''));

            $key = match ($type) {
                StructureRelationType::FlowsInto => 'tutor.rel_flows_into',
                StructureRelationType::PartOf => 'tutor.rel_part_of',
                StructureRelationType::Counterpart => 'tutor.rel_counterpart',
                default => 'tutor.rel_next_to',
            };

            $phrases[] = $this->p($key, ['name' => $this->nameOf($item)]);
        }

        $sentence = implode('; ', $phrases);

        return $this->bangla() ? $sentence : ucfirst($sentence);
    }

    private function titleLine(AnatomicalStructure $structure): string
    {
        $ta = $structure->ta_term;
        $name = $this->nameOf($structure);

        return is_string($ta) && trim($ta) !== '' && mb_strtolower($ta) !== mb_strtolower($name)
            ? "**{$name}** · *{$ta}*"
            : "**{$name}**";
    }

    private function nameLead(AnatomicalStructure $structure): ?string
    {
        if (! $this->filled($structure->ta_term)) {
            return null;
        }

        return $this->p('tutor.name_lead', ['name' => $this->nameOf($structure), 'ta' => (string) $structure->ta_term]);
    }

    /**
     * @param  list<RetrievedChunk>  $sources
     */
    private function excerptLead(array $sources, string $question, ?string $phrase): ?string
    {
        return $this->excerptBlock($sources, $question, $phrase, 2);
    }

    /**
     * @param  list<RetrievedChunk>  $sources
     */
    private function excerptBlock(array $sources, string $question, ?string $phrase, int $sentences = 2): ?string
    {
        $excerpt = $this->bestSourceText($sources, $question, $phrase, $sentences);

        return $excerpt === null ? null : $this->p('tutor.from_reference', ['text' => $excerpt]);
    }

    /**
     * The sentences from the cited sources that best match the question.
     *
     * Sources were already chosen for relevance (vector threshold, or keyword
     * match), so the top source is used even when no single sentence shares a
     * word with the question — it is still the best evidence on hand.
     *
     * @param  list<RetrievedChunk>  $sources
     */
    private function bestSourceText(array $sources, string $question, ?string $phrase, int $count): ?string
    {
        if ($sources === []) {
            return null;
        }

        $keywords = $this->text->keywords($question);
        $terms = $this->intent->terms($this->intent->detect($question), $this->locale);

        // Ranked per source, never across them: a pronoun in one passage must
        // not be read as referring to a sentence from another.
        $best = null;
        $bestScore = 0;

        foreach ($sources as $source) {
            ['sentences' => $sentences, 'scores' => $scores, 'sections' => $sections] = $this->text->scorePassage(
                $source->content,
                $keywords,
                $terms,
                $phrase,
            );

            if ($scores !== [] && max($scores) > $bestScore) {
                $bestScore = max($scores);
                $best = $this->text->pick($sentences, $scores, $count, $sections);
            }
        }

        if ($best === null) {
            $sentences = $this->text->sentences($sources[0]->content);
            $best = $sentences === [] ? [trim($sources[0]->content)] : array_slice($sentences, 0, max(1, $count));
        }

        $text = trim(implode(' ', $best));

        return $text === '' ? null : $text;
    }

    /**
     * Sentences from the structure's own curated fields that answer the
     * question's specific words — "why is its wall thicker?" finds "its wall is
     * roughly three times thicker…" in the description.
     */
    private function curatedMatch(AnatomicalStructure $structure, string $question): ?string
    {
        $keywords = array_values(array_diff(
            $this->text->keywords($question),
            $this->text->keywords($structure->name),
            $this->text->keywords($this->nameOf($structure)),
        ));

        if ($keywords === []) {
            return null;
        }

        $best = null;
        $bestScore = 0;

        foreach (['description', 'function', 'location'] as $field) {
            $value = $this->field($structure, $field);

            if ($value === null) {
                continue;
            }

            foreach ($this->text->splitSentences($value) as $sentence) {
                $score = $this->text->score($sentence, $keywords);

                if ($score > $bestScore && $score >= min(2, count($keywords))) {
                    $best = $sentence;
                    $bestScore = $score;
                }
            }
        }

        return $best;
    }

    private function mistakeNudge(LearningContext $context, AnatomicalStructure $structure): ?string
    {
        $own = [mb_strtolower($structure->name), mb_strtolower($this->nameOf($structure))];

        foreach ($context->recentMistakes as $name) {
            if (! in_array(mb_strtolower($name), $own, true)) {
                return $this->p('tutor.mistake', ['name' => $name]);
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, AnatomicalStructure>  $related
     * @param  list<string>  $covered
     * @return list<string>
     */
    private function structureFollowUps(AnatomicalStructure $structure, Collection $related, array $covered): array
    {
        $name = $this->nameOf($structure);
        $options = [
            'function' => $this->p('follow.what_does', ['name' => $name]),
            'location' => $this->whereIs($name),
            'relation' => $this->p('follow.connected', ['name' => $name]),
        ];

        $followUps = [];

        foreach ($options as $intent => $question) {
            if (! in_array($intent, $covered, true)) {
                $followUps[] = $question;
            }
        }

        $next = $related->first();

        if ($next instanceof AnatomicalStructure) {
            $followUps[] = $this->p('follow.what_does', ['name' => $this->nameOf($next)]);
        }

        return array_slice($followUps, 0, 3);
    }

    /**
     * "Where is the heart?" but "Where are the lungs?"; Bangla has one form.
     */
    private function whereIs(string $name): string
    {
        $plural = ! $this->bangla() && preg_match('/[^s]s$/iu', $name) === 1;

        return $this->p($plural ? 'follow.where_are' : 'follow.where_is', ['name' => $name]);
    }

    /** The first $count sentences, split on . ! ? and the danda. */
    private function sentences(string $text, int $count): string
    {
        return implode(' ', array_slice($this->text->splitSentences($text), 0, $count));
    }

    /**
     * Join blocks with blank lines, dropping whole blocks once over budget so
     * the answer never ends mid-list.
     *
     * @param  list<string|null>  $blocks
     */
    private function assemble(array $blocks): string
    {
        $kept = [];
        $words = 0;

        foreach ($blocks as $block) {
            if ($block === null || trim($block) === '') {
                continue;
            }

            $count = count(preg_split('/\s+/u', trim($block), -1, PREG_SPLIT_NO_EMPTY) ?: []);

            if ($kept !== [] && $words + $count > self::WORD_BUDGET) {
                continue;
            }

            $kept[] = trim($block);
            $words += $count;
        }

        return implode("\n\n", $kept);
    }

    /*
    |---------------------------------------------------------------------------
    | Locale
    |---------------------------------------------------------------------------
    */

    private function bangla(): bool
    {
        return Phrasebook::isBangla($this->locale);
    }

    /**
     * The retrieved passages a reply in $locale can quote: under Bangla only
     * the Bangla ones, so an English fallback passage is neither quoted nor
     * cited (handover 19, C8). English quotes whatever was retrieved, as
     * before.
     *
     * @param  list<RetrievedChunk>  $sources
     * @return list<RetrievedChunk>
     */
    public static function quotableIn(array $sources, string $locale): array
    {
        if (! Phrasebook::isBangla($locale)) {
            return $sources;
        }

        return array_values(array_filter(
            $sources,
            static fn (RetrievedChunk $source): bool => BanglaText::isBangla($source->content),
        ));
    }

    /**
     * The name a quoted passage calls the subject by: the Bangla guides name
     * it in Bangla, the English ones in English.
     */
    private function sourceName(Organ|AnatomicalStructure $model): string
    {
        return $this->bangla() ? $this->nameOf($model) : $model->name;
    }

    /**
     * @param  array<string, string|int|float>  $params
     */
    private function p(string $key, array $params = []): string
    {
        return Phrasebook::text($key, $this->locale, $params);
    }

    /** A structure's or organ's display name in this locale. */
    private function nameOf(Organ|AnatomicalStructure $model): string
    {
        $name = $model->translated('name', $this->locale);

        return is_string($name) && trim($name) !== '' ? $name : (string) $model->name;
    }

    /** A translatable text field in this locale, or null when blank. */
    private function field(Organ|AnatomicalStructure $model, string $field): ?string
    {
        $value = $model->translated($field, $this->locale);

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    /** Any translatable string column, '' when blank. */
    private function translatedString(Model $model, string $field): string
    {
        $value = method_exists($model, 'translated') ? $model->translated($field, $this->locale) : $model->getAttribute($field);

        return is_string($value) ? $value : '';
    }

    /** What a part is for: its function, else its description. */
    private function jobOf(AnatomicalStructure $structure): string
    {
        return $this->field($structure, 'function') ?? $this->field($structure, 'description') ?? '';
    }

    /** English fields read inside a sentence start lower-case; Bangla has no case. */
    private function lowerFirst(string $text): string
    {
        return $this->bangla() ? $text : $this->text->lowerFirst($text);
    }

    private function filled(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }
}
