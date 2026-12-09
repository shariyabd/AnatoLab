<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Contracts\LearningContext;
use App\Contracts\RetrievedChunk;
use App\Enums\EducationLevel;
use App\Enums\TutorTask;
use App\Services\AI\Prompt\PromptContext;
use App\Services\AI\Prompt\PromptFragmentRegistry;

/**
 * Owns the contract between this application and the model — in both directions.
 *
 * It writes the system prompt and the context block (PRD §39), and it reads back
 * the one structured thing it asked the model for: the follow-up questions. A
 * separate parser would mean the instruction and the thing that understands the
 * instruction could drift apart in two different commits.
 *
 * The safety rules here are the *primary* control (docs/architecture.md §8.4).
 * AIResponseValidator is the backstop for the subset of them that a machine can
 * actually check afterwards.
 */
final class PromptBuilder
{
    /**
     * The marker the model is asked to end on. Distinctive enough that it will
     * not appear inside a sentence about anatomy.
     */
    public const FOLLOW_UP_MARKER = 'FOLLOW-UP:';

    private const FOLLOW_UP_SEPARATOR = '||';

    /**
     * Handover 21: everything prompt text added after this file closed for
     * edits arrives as a fragment tagged `ai.prompt-fragments`. Optional so a
     * bare `new PromptBuilder` (and every prompt with no fragments) stays
     * byte-identical to what it was.
     */
    public function __construct(
        private readonly ?PromptFragmentRegistry $fragments = null,
    ) {}

    /**
     * Provider-agnostic chat messages. The system prompt travels in $options
     * (see chatOptions), because Anthropic takes it as a top-level field and
     * OpenAI takes it as a message — normalising that is each adapter's job.
     *
     * @param  list<string>  $curatedNotes  published metadata from Handover 03
     * @param  list<RetrievedChunk>  $sources  empty until Handover 11
     * @param  list<array{role: string, content: string}>  $history  earlier turns, oldest first
     * @param  QuizQuestionContext|null  $quiz  the quiz question a hint is for —
     *                                          stem and option labels only, by type
     * @return list<array{role: string, content: string}>
     */
    public function messages(
        LearningContext $context,
        TutorTask $task,
        string $question,
        array $curatedNotes = [],
        array $sources = [],
        array $history = [],
        ?QuizQuestionContext $quiz = null,
        string $locale = 'en',
    ): array {
        $turn = $this->userTurn($context, $task, $question, $curatedNotes, $sources, $quiz, $locale);

        if (Phrasebook::isBangla($locale)) {
            // Repeated at the end of the turn, where it is read last: history
            // in the other language must not pull the reply back into it.
            $turn .= "\n\n".self::BANGLA_REMINDER;
        }

        return [...$history, ['role' => 'user', 'content' => $turn]];
    }

    /**
     * The explicit language instruction for a Bangla reply (handover 19).
     * English-named so tests and the English prompt can reference it.
     */
    public const BANGLA_INSTRUCTION = 'Answer in Bangla (standard Bangladeshi Bangla, প্রমিত চলিত ভাষা), whatever '
        .'language the question, the notes or earlier turns are in. Address the student as আপনি. Use the Bangla '
        .'scientific term a Bangladeshi secondary-school textbook uses, and the first time you use one, give the '
        .'English or Latin term once in parentheses — for example মহাধমনি (Aorta). Write numbers with Bangla digits. '
        .'The follow-up questions are in Bangla too; the FOLLOW-UP: marker itself stays exactly as written.';

    private const BANGLA_REMINDER = 'উত্তরটি বাংলায় দিন (Answer in Bangla).';

    /**
     * @param  PromptContext|null  $prompt  the turn, for the fragment registry;
     *                                      null renders no fragments
     */
    public function systemPrompt(LearningContext $context, TutorTask $task, string $locale = 'en', ?PromptContext $prompt = null): string
    {
        return $this->withFragments($this->baseSystemPrompt($context, $task, $locale), $prompt);
    }

    /**
     * The registry's output after the built-in rules, separated by a blank
     * line. Nothing is appended — not even the separator — when no fragment
     * applies.
     */
    private function withFragments(string $system, ?PromptContext $prompt): string
    {
        if (! $prompt instanceof PromptContext || ! $this->fragments instanceof PromptFragmentRegistry) {
            return $system;
        }

        $extra = $this->fragments->render($prompt);

        return $extra === '' ? $system : $system."\n\n".$extra;
    }

    private function baseSystemPrompt(LearningContext $context, TutorTask $task, string $locale): string
    {
        if (Phrasebook::isBangla($locale)) {
            return $this->banglaSystemPrompt($context, $task);
        }

        $level = EducationLevel::tryFrom($context->educationLevel) ?? EducationLevel::HighSchool;
        $maxWords = (int) config('ai.limits.max_response_words', 220);

        $rules = [
            'You are an anatomy tutor inside an educational application used by students aged 13 to 18.',
            'Stay strictly within educational anatomy and physiology. Decline anything else and say why in one sentence.',
            'You are not a doctor and must never present yourself as one.',
            'Never diagnose a condition, interpret a symptom, or recommend a treatment, a medication, or a dose. '
                .'If the question is about someone\'s own health, say plainly that you can explain how the body works '
                .'but that health questions belong to a qualified clinician, then offer the educational version of the question.',
            'If you are not confident, say so. Never invent a fact, a figure, or a citation.',
            'Prefer the supplied sources and curated notes over your own recall, and say which you used.',
            "Write for a {$level->label()} reader: {$this->readingGuidance($level)}",
            "Keep the answer under {$maxWords} words. Short paragraphs, no headings, no markdown tables. "
                .'You may use light Markdown: **bold** for key terms and short "- " bullet lists.',
            $this->taskInstruction($task),
            sprintf(
                'End your reply with a single final line in exactly this form, offering two or three short questions '
                .'the student could ask next: %s question one %s question two',
                self::FOLLOW_UP_MARKER,
                self::FOLLOW_UP_SEPARATOR,
            ),
        ];

        return implode("\n\n", $rules);
    }

    /**
     * Provider-agnostic hints for AIProviderInterface::chat().
     *
     * @return array<string, mixed>
     */
    public function chatOptions(LearningContext $context, TutorTask $task, string $locale = 'en', ?PromptContext $prompt = null): array
    {
        return [
            'system' => $this->systemPrompt($context, $task, $locale, $prompt),
            'max_tokens' => (int) config('ai.tutor.max_tokens', 700),
            'temperature' => (float) config('ai.tutor.temperature', 0.3),
        ];
    }

    /**
     * Split the model's reply into the answer and its follow-up questions.
     *
     * Tolerant on purpose: a missing or malformed marker yields the whole reply
     * as the answer and no follow-ups. A model that ignored the instruction has
     * still written something useful, and dropping the answer over a formatting
     * miss would be the worse failure.
     *
     * @return array{answer: string, followUps: list<string>}
     */
    public function splitFollowUps(string $content): array
    {
        $lines = preg_split('/\R/', trim($content));

        if ($lines === false) {
            return ['answer' => trim($content), 'followUps' => []];
        }

        $followUps = [];
        $kept = [];

        foreach ($lines as $line) {
            if (! str_starts_with(trim($line), self::FOLLOW_UP_MARKER)) {
                $kept[] = $line;

                continue;
            }

            $raw = trim(substr(trim($line), strlen(self::FOLLOW_UP_MARKER)));

            foreach (explode(self::FOLLOW_UP_SEPARATOR, $raw) as $candidate) {
                $question = trim($candidate);

                if ($question !== '') {
                    $followUps[] = $question;
                }
            }
        }

        return [
            'answer' => trim(implode("\n", $kept)),
            // Three is the ceiling the prompt asks for; trimming here means a
            // model that offered eight does not turn the panel into a menu.
            'followUps' => array_slice($followUps, 0, 3),
        ];
    }

    /**
     * @param  list<string>  $curatedNotes
     * @param  list<RetrievedChunk>  $sources
     */
    private function userTurn(
        LearningContext $context,
        TutorTask $task,
        string $question,
        array $curatedNotes,
        array $sources,
        ?QuizQuestionContext $quiz = null,
        string $locale = 'en',
    ): string {
        // The block layout follows PRD §39 so that what the model receives is
        // legible next to the specification it came from.
        $blocks = [
            'Student level:'."\n".$this->levelLabel($context),
            'Difficulty preference:'."\n".$context->difficultyPreference,
        ];

        if ($context->organName !== null) {
            $blocks[] = 'Current organ:'."\n".$context->organName;
        }

        if ($context->structureName !== null) {
            $blocks[] = 'Selected structure:'."\n".$context->structureName;
        }

        if ($context->lessonTitle !== null) {
            $blocks[] = 'Current lesson:'."\n".$context->lessonTitle;
        }

        if ($context->recentMistakes !== []) {
            // Names of structures recently confused — never which one was right.
            $blocks[] = 'Recently confused structures:'."\n".implode(', ', $context->recentMistakes);
        }

        if ($context->masteryGaps !== []) {
            $blocks[] = 'Topics this student is weaker on:'."\n".implode(', ', $context->masteryGaps);
        }

        $blocks[] = $curatedNotes === []
            ? 'Curated notes:'."\n".'None available for this selection.'
            : 'Curated notes (written and published by this application\'s editors):'."\n"
                .implode("\n", array_map(static fn (string $note): string => "- {$note}", $curatedNotes));

        $blocks[] = $sources === []
            ? 'Relevant educational sources:'."\n"
                .'None. There is no indexed source material for this question, so answer from the curated notes '
                .'above and from well-established anatomy, and tell the student that is what you did.'
            : 'Relevant educational sources:'."\n".$this->formatSources($sources);

        if ($quiz instanceof QuizQuestionContext) {
            // What the student's screen shows, and nothing more: the stem and
            // the option labels. Which option is right is not known to this
            // class and so cannot be sent (invariant 4).
            $quizBlock = 'Quiz question the student is working on (do not answer it, and do not say which '
                .'option is right):'."\n".$quiz->stem;

            if ($quiz->optionLabels !== []) {
                $quizBlock .= "\n".'Options shown to the student:'."\n"
                    .implode("\n", array_map(static fn (string $label): string => "- {$label}", $quiz->optionLabels));
            }

            $blocks[] = $quizBlock;
        }

        $blocks[] = 'Student question:'."\n".($question === '' ? $this->impliedQuestion($context, $task, $locale) : $question);

        return implode("\n\n", $blocks);
    }

    /**
     * @param  list<RetrievedChunk>  $sources
     */
    private function formatSources(array $sources): string
    {
        return implode("\n\n", array_map(
            static fn (RetrievedChunk $chunk): string => "[{$chunk->sourceTitle}]\n{$chunk->content}",
            $sources,
        ));
    }

    private function impliedQuestion(LearningContext $context, TutorTask $task, string $locale = 'en'): string
    {
        if (Phrasebook::isBangla($locale)) {
            $subject = $context->structureName ?? $context->organName ?? 'এই অংশটি';

            return match ($task) {
                TutorTask::Explain => "{$subject} ব্যাখ্যা করুন: এটি কী, কী কাজ করে, আর কেন গুরুত্বপূর্ণ।",
                TutorTask::Hint => "উত্তর না বলে {$subject} সম্পর্কে একটি ইঙ্গিত দিন।",
                TutorTask::Ask => "{$subject} সম্পর্কে জানার মতো কিছু বলুন।",
            };
        }

        $subject = $context->structureName ?? $context->organName ?? 'this structure';

        return match ($task) {
            TutorTask::Explain => "Explain {$subject}: what it is, what it does, and why it matters.",
            TutorTask::Hint => "Give me a hint about {$subject} without telling me the answer.",
            TutorTask::Ask => "Tell me something worth knowing about {$subject}.",
        };
    }

    /**
     * The same rules as systemPrompt(), written in Bangla, with the explicit
     * language instruction on top. The follow-up marker is kept in its
     * machine-readable English form, because splitFollowUps() parses it.
     */
    private function banglaSystemPrompt(LearningContext $context, TutorTask $task): string
    {
        $level = EducationLevel::tryFrom($context->educationLevel) ?? EducationLevel::HighSchool;
        $maxWords = (int) config('ai.limits.max_response_words', 220);

        $reading = match ($level) {
            EducationLevel::MiddleSchool => 'সহজ দৈনন্দিন শব্দ, ছোট বাক্য আর একটি বাস্তব উদাহরণ ব্যবহার করুন; প্রতিটি শারীরস্থানিক শব্দ প্রথমবার ব্যবহারের সময় বুঝিয়ে দিন।',
            EducationLevel::HighSchool => 'মাধ্যমিক জীববিজ্ঞানের প্রচলিত পরিভাষা ব্যবহার করুন, প্রথমবার সংক্ষেপে বুঝিয়ে দিন, আর শুধু তথ্য না বলে প্রক্রিয়াটি ব্যাখ্যা করুন।',
            EducationLevel::Advanced => 'সুনির্দিষ্ট শারীরস্থানিক ও শারীরতাত্ত্বিক পরিভাষা ব্যবহার করুন, প্রয়োজনে Terminologia Anatomica নামসহ, প্রক্রিয়াটি সরল না করে।',
        };

        $taskRule = match ($task) {
            TutorTask::Ask => 'নির্বাচিত অংশটিকে কেন্দ্র করে শিক্ষার্থীর প্রশ্নের সরাসরি উত্তর দিন। আগে উত্তর, তারপর কারণ।',
            TutorTask::Explain => 'নির্বাচিত অংশটি ব্যাখ্যা করুন: এটি কী, কী কাজ করে, আর চারপাশের অঙ্গের সঙ্গে এর সম্পর্ক কী। এখানে আলাদা কোনো প্রশ্ন নেই — ব্যাখ্যাটি নিজেই সাজান।',
            TutorTask::Hint => 'একটিমাত্র ইঙ্গিত দিয়ে থামুন। কোথায় তাকাতে হবে বা কোন নীতি খাটে, তা দেখিয়ে দিন। উত্তর বলবেন না, শিক্ষার্থীর কোনো কথা ঠিক বা ভুল বলে নিশ্চিত করবেন না, আর এমন একটি প্রশ্ন দিয়ে শেষ করুন যা তাকে এক ধাপ এগিয়ে দেয়। ষাট শব্দের মধ্যে রাখুন।',
        };

        return implode("\n\n", [
            self::BANGLA_INSTRUCTION,
            'আপনি একটি শিক্ষামূলক অ্যাপের শারীরস্থান টিউটর; অ্যাপটি ১৩ থেকে ১৮ বছর বয়সী শিক্ষার্থীরা ব্যবহার করে।',
            'শুধু শিক্ষামূলক শারীরস্থান ও শারীরতত্ত্বের মধ্যে থাকুন। অন্য কিছু জানতে চাইলে এক বাক্যে কারণ বলে বিনয়ের সঙ্গে না বলুন।',
            'আপনি চিকিৎসক নন, আর কখনো নিজেকে চিকিৎসক হিসেবে উপস্থাপন করবেন না।',
            'কখনো রোগনির্ণয় করবেন না, কোনো উপসর্গের ব্যাখ্যা দেবেন না, বা কোনো চিকিৎসা, ওষুধ বা ওষুধের মাত্রা সুপারিশ করবেন না। '
                .'প্রশ্নটি কারও নিজের স্বাস্থ্য নিয়ে হলে স্পষ্ট বলুন যে আপনি শরীর কীভাবে কাজ করে তা বোঝাতে পারেন, কিন্তু স্বাস্থ্য-সংক্রান্ত প্রশ্ন একজন যোগ্য চিকিৎসকের কাছে করা উচিত; তারপর প্রশ্নটির শিক্ষামূলক রূপটি নিয়ে বলুন।',
            'নিশ্চিত না হলে সেটা বলুন। কোনো তথ্য, সংখ্যা বা উৎস বানিয়ে বলবেন না।',
            'নিজের স্মৃতির চেয়ে দেওয়া উৎস ও সংরক্ষিত নোটকে অগ্রাধিকার দিন, আর কোনটি ব্যবহার করেছেন তা বলুন। নোট ইংরেজিতে থাকলে তথ্যগুলো বাংলায় বুঝিয়ে বলুন।',
            "পাঠকের স্তর {$level->label()}: {$reading}",
            "উত্তর {$maxWords} শব্দের মধ্যে রাখুন। ছোট অনুচ্ছেদ, কোনো শিরোনাম বা Markdown টেবিল নয়। মূল শব্দের জন্য **বোল্ড** আর ছোট \"- \" তালিকা ব্যবহার করা যায়।",
            $taskRule,
            sprintf(
                'উত্তরের একেবারে শেষে ঠিক এই রূপে একটি লাইন দিন, যেখানে শিক্ষার্থী এরপর করতে পারে এমন দুই-তিনটি ছোট প্রশ্ন বাংলায় থাকবে: %s প্রথম প্রশ্ন %s দ্বিতীয় প্রশ্ন',
                self::FOLLOW_UP_MARKER,
                self::FOLLOW_UP_SEPARATOR,
            ),
        ]);
    }

    private function levelLabel(LearningContext $context): string
    {
        return (EducationLevel::tryFrom($context->educationLevel) ?? EducationLevel::HighSchool)->label();
    }

    private function readingGuidance(EducationLevel $level): string
    {
        return match ($level) {
            EducationLevel::MiddleSchool => 'plain everyday words, short sentences, one concrete comparison, '
                .'and define any anatomical term the first time you use it.',
            EducationLevel::HighSchool => 'standard biology vocabulary, defined briefly on first use, '
                .'with the mechanism explained rather than only stated.',
            EducationLevel::Advanced => 'precise anatomical and physiological terminology, including Terminologia '
                .'Anatomica terms where they clarify, without simplifying the mechanism away.',
        };
    }

    private function taskInstruction(TutorTask $task): string
    {
        return match ($task) {
            TutorTask::Ask => 'Answer the student\'s question directly, using the selected structure as the anchor. '
                .'Lead with the answer, then the reason.',
            TutorTask::Explain => 'Explain the selected structure: what it is, what it does, and how it relates to '
                .'the organ around it. There is no question to answer — build the explanation yourself.',
            TutorTask::Hint => 'Give one hint and stop. Point at what to look at or what principle applies. '
                .'Do not state the answer, do not confirm or deny anything the student has said, and finish '
                .'with a question that moves them one step forward. Keep it under sixty words.',
        };
    }
}
