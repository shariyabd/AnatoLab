<?php

declare(strict_types=1);

namespace App\Services\AI\Offline;

use App\Enums\HealthAgeBand;
use App\Enums\HealthTopicType;
use App\Enums\TutorIntent;
use App\Models\AnatomicalStructure;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Models\User;
use App\Services\AI\BanglaText;
use App\Services\AI\Phrasebook;
use App\Services\Anatomy\AnatomyGraphService;
use App\Services\Anatomy\BodyStoryService;
use App\Services\Anatomy\Graph\GraphNode;
use App\Services\Health\HealthAudience;
use App\Services\Health\HealthContentService;
use App\Services\Health\HealthStatementView;
use App\Support\I18n\LocalizedJson;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Offline answers to the six Point-and-Ask questions (handover 22), in
 * English and Bangla.
 *
 * Every fact comes from the database, grounded per intent:
 *
 * | intent        | grounding                                                  |
 * |---------------|------------------------------------------------------------|
 * | what_is       | the structure's name, description and location            |
 * | function      | its `function` column                                      |
 * | importance    | its function, and the organ story's `how_it_works`         |
 * | connections   | AnatomyGraphService::neighbourhood                         |
 * | failure       | the organ's published conditions (educational only)        |
 * | keep_healthy  | **approved** health statements only, structure then organ; |
 * |               | else the story's `needs`, labelled general guidance        |
 *
 * Returns null when it has nothing grounded to say, so the composer falls
 * back to its ordinary answer. Actions are raw: the caller validates them
 * exactly as it validates a model's.
 */
final class IntentAnswerer
{
    private const EN = [
        'what_is.lead' => '**{name}** is part of the {organ}.',
        'what_is.what' => '**What it is:** {text}',
        'what_is.where' => '**Where it is:** {text}',
        'what_is.organ' => '**{organ}:** {text}',
        'function.lead' => '**What the {name} does:** {text}',
        'importance.lead' => '**Why the {name} matters**',
        'importance.job' => 'Its job: {text}',
        'importance.organ' => '**How the {organ} works:** {text}',
        'connections.lead' => '**What the {name} is connected to:**',
        'connections.more' => 'The Connections tab shows these as a map; choose one to see it on the model.',
        'failure.lead' => '**If the {name} does not work properly**',
        'failure.job' => '**Its normal job:** {text}',
        'failure.conditions' => 'Conditions that can affect the {organ} — examples of how the body is affected:',
        'healthy.lead' => '**Keeping the {organ} healthy**',
        'healthy.general' => '**General guidance** for the {organ}, from the course\'s own notes (not yet reviewed by a health professional):',
        'healthy.note' => '*This is general education, not personal advice — a question about your own health belongs with a doctor.*',
    ];

    private const BN = [
        'what_is.lead' => '**{name}** {organ|of} একটি অংশ।',
        'what_is.what' => '**এটি কী:** {text}',
        'what_is.where' => '**কোথায় থাকে:** {text}',
        'what_is.organ' => '**{organ}:** {text}',
        'function.lead' => '**{name} যা করে:** {text}',
        'importance.lead' => '**{name} কেন গুরুত্বপূর্ণ**',
        'importance.job' => 'এর কাজ: {text}',
        'importance.organ' => '**{organ} কীভাবে কাজ করে:** {text}',
        'connections.lead' => '**{name} যেগুলোর সঙ্গে যুক্ত:**',
        'connections.more' => '"সংযোগ" ট্যাবে এগুলো মানচিত্রের মতো দেখা যায়; মডেলে দেখতে যেকোনো একটি বেছে নিন।',
        'failure.lead' => '**{name} ঠিকমতো কাজ না করলে**',
        'failure.job' => '**এর স্বাভাবিক কাজ:** {text}',
        'failure.conditions' => '{organ|of} যেসব রোগ হতে পারে — শরীর কীভাবে প্রভাবিত হয় তার উদাহরণ:',
        'healthy.lead' => '**{organ} সুস্থ রাখা**',
        'healthy.general' => '{organ|of} জন্য **সাধারণ নির্দেশনা**, কোর্সের নিজস্ব নোট থেকে (এখনো কোনো স্বাস্থ্য বিশেষজ্ঞ পর্যালোচনা করেননি):',
        'healthy.note' => '*এটি সাধারণ শিক্ষামূলক তথ্য, ব্যক্তিগত পরামর্শ নয় — নিজের স্বাস্থ্য নিয়ে প্রশ্ন থাকলে চিকিৎসকের সঙ্গে কথা বলুন।*',
    ];

    /** Which other questions to offer after each one. */
    private const NEXT = [
        'what_is' => ['function', 'connections', 'importance'],
        'function' => ['importance', 'connections', 'failure'],
        'importance' => ['failure', 'keep_healthy', 'connections'],
        'connections' => ['function', 'importance', 'failure'],
        'failure' => ['keep_healthy', 'function', 'importance'],
        'keep_healthy' => ['failure', 'function', 'what_is'],
    ];

    private const MAX_EDGES = 8;

    private const MAX_STATEMENTS = 5;

    private string $locale = 'en';

    public function __construct(
        private readonly TextMatcher $text,
        private readonly BodyStoryService $stories,
        private readonly AnatomyGraphService $graph,
        private readonly HealthContentService $health,
    ) {}

    /**
     * @param  User|null  $user  for the health audience (age band, region)
     */
    public function answer(
        TutorIntent $intent,
        ?Organ $organ,
        ?AnatomicalStructure $structure,
        ?User $user = null,
        string $locale = 'en',
    ): ?ComposedAnswer {
        $this->locale = $locale;
        $organ ??= $structure?->organ;

        if (! $organ instanceof Organ || $intent === TutorIntent::Free) {
            return null;
        }

        return match ($intent) {
            TutorIntent::WhatIs => $this->whatIs($organ, $structure),
            TutorIntent::Function => $this->function($structure),
            TutorIntent::Importance => $this->importance($organ, $structure),
            TutorIntent::Connections => $this->connections($structure),
            TutorIntent::Failure => $this->failure($organ, $structure),
            TutorIntent::KeepHealthy => $this->keepHealthy($organ, $structure, $user),
        };
    }

    private function whatIs(Organ $organ, ?AnatomicalStructure $structure): ?ComposedAnswer
    {
        if (! $structure instanceof AnatomicalStructure) {
            $description = $this->field($organ, 'description');

            return $description === null ? null : $this->composed(
                TutorIntent::WhatIs,
                [$this->p('what_is.organ', ['organ' => $this->nameOf($organ), 'text' => $this->sentences($description, 3)])],
                [],
            );
        }

        $blocks = [$this->p('what_is.lead', ['name' => $this->nameOf($structure), 'organ' => $this->nameOf($organ)])];

        $description = $this->field($structure, 'description');
        $location = $this->field($structure, 'location');

        if ($description !== null) {
            $blocks[] = $this->p('what_is.what', ['text' => $this->sentences($description, 2)]);
        }

        if ($location !== null) {
            $blocks[] = $this->p('what_is.where', ['text' => $location]);
        }

        return $this->composed(TutorIntent::WhatIs, $blocks, [
            ['type' => 'focus', 'structureId' => $this->idOf($structure)],
            ['type' => 'highlight', 'structureIds' => [$this->idOf($structure)], 'tone' => 'primary'],
        ]);
    }

    private function function(?AnatomicalStructure $structure): ?ComposedAnswer
    {
        $function = $structure instanceof AnatomicalStructure ? $this->field($structure, 'function') : null;

        if ($structure === null || $function === null) {
            return null;
        }

        return $this->composed(
            TutorIntent::Function,
            [$this->p('function.lead', ['name' => $this->nameOf($structure), 'text' => $function])],
            [['type' => 'highlight', 'structureIds' => [$this->idOf($structure)], 'tone' => 'primary']],
        );
    }

    private function importance(Organ $organ, ?AnatomicalStructure $structure): ?ComposedAnswer
    {
        $story = $this->stories->forOrgan($organ, $this->locale)->story;
        $how = $story instanceof OrganStory ? $this->string($story, 'how_it_works') : '';
        $job = $structure instanceof AnatomicalStructure ? $this->field($structure, 'function') : null;

        if (trim($how) === '' && $job === null) {
            return null;
        }

        $subject = $structure ?? $organ;
        $blocks = [$this->p('importance.lead', ['name' => $this->nameOf($subject)])];

        if ($job !== null) {
            $blocks[] = $this->p('importance.job', ['text' => $job]);
        }

        if (trim($how) !== '') {
            $blocks[] = $this->p('importance.organ', ['organ' => $this->nameOf($organ), 'text' => $this->sentences($how, 2)]);
        }

        return $this->composed(
            TutorIntent::Importance,
            $blocks,
            $structure instanceof AnatomicalStructure ? [['type' => 'focus', 'structureId' => $this->idOf($structure)]] : [],
        );
    }

    private function connections(?AnatomicalStructure $structure): ?ComposedAnswer
    {
        if (! $structure instanceof AnatomicalStructure) {
            return null;
        }

        $graph = $this->graph->neighbourhood($structure, 1, $this->locale);
        $root = $graph->root->id;
        $names = [];

        foreach ($graph->nodes as $node) {
            $names[$node->id] = $node;
        }

        $lines = [];

        foreach ($graph->edges as $edge) {
            if (count($lines) >= self::MAX_EDGES || ($edge->from !== $root && $edge->to !== $root)) {
                continue;
            }

            $from = $names[$edge->from] ?? null;
            $to = $names[$edge->to] ?? null;

            if (! $from instanceof GraphNode || ! $to instanceof GraphNode) {
                continue;
            }

            $line = $edge->from === $root
                ? "- {$from->name} → **{$to->name}**"
                : "- **{$from->name}** → {$to->name}";

            $lines[] = $edge->label !== null && $edge->label !== '' ? "{$line} · *{$edge->label}*" : $line;
        }

        if ($lines === []) {
            return null;
        }

        return $this->composed(
            TutorIntent::Connections,
            [
                $this->p('connections.lead', ['name' => $this->nameOf($structure)])."\n".implode("\n", $lines),
                $this->p('connections.more'),
            ],
            [['type' => 'relate', 'structureId' => $this->idOf($structure)]],
        );
    }

    private function failure(Organ $organ, ?AnatomicalStructure $structure): ?ComposedAnswer
    {
        /** @var Collection<int, OrganCondition> $conditions */
        $conditions = $this->stories->forOrgan($organ, $this->locale)->conditions;
        $job = $structure instanceof AnatomicalStructure ? $this->field($structure, 'function') : null;

        if ($conditions->isEmpty() && $job === null) {
            return null;
        }

        $subject = $structure ?? $organ;
        $blocks = [$this->p('failure.lead', ['name' => $this->nameOf($subject)])];

        if ($job !== null) {
            $blocks[] = $this->p('failure.job', ['text' => $job]);
        }

        if ($conditions->isNotEmpty()) {
            $lines = [];

            foreach ($this->conditionsFirst($conditions, $structure)->take(4) as $condition) {
                $lines[] = '- **'.$this->string($condition, 'name').':** '
                    .$this->text->firstSentence($this->string($condition, 'summary'), 220);
            }

            $blocks[] = $this->p('failure.conditions', ['organ' => $this->nameOf($organ)])."\n".implode("\n", $lines);
        }

        // Educational, never diagnostic: the composer's own closing note.
        $blocks[] = Phrasebook::text('tutor.story_conditions_note', $this->locale);

        return $this->composed(
            TutorIntent::Failure,
            $blocks,
            $structure instanceof AnatomicalStructure
                ? [['type' => 'highlight', 'structureIds' => [$this->idOf($structure)], 'tone' => 'primary']]
                : [],
        );
    }

    /**
     * Approved statements only — never a draft or a statement under review —
     * for the structure, then the organ. With none, the organ story's `needs`,
     * labelled as general, unreviewed guidance.
     */
    private function keepHealthy(Organ $organ, ?AnatomicalStructure $structure, ?User $user): ?ComposedAnswer
    {
        $audience = $user instanceof User
            ? HealthAudience::fromUser($user, $this->locale)
            : new HealthAudience(HealthAgeBand::Teen, null, $this->locale);

        $statements = collect();

        foreach (array_filter([$structure, $organ]) as $subject) {
            foreach ([HealthTopicType::HealthyHabits, HealthTopicType::Prevention] as $topic) {
                $statements = $statements->merge($this->health->approvedStatements($subject, $topic, $audience, $this->locale));
            }

            if ($statements->isNotEmpty()) {
                break;
            }
        }

        $organName = $this->nameOf($organ);

        if ($statements->isNotEmpty()) {
            $lines = $statements
                ->unique(static fn (HealthStatementView $statement): int => $statement->id)
                ->take(self::MAX_STATEMENTS)
                ->map(static fn (HealthStatementView $statement): string => "- {$statement->body} *({$statement->source->publisher})*")
                ->values()
                ->all();

            return $this->composed(TutorIntent::KeepHealthy, [
                $this->p('healthy.lead', ['organ' => $organName])."\n".implode("\n", $lines),
                $this->p('healthy.note'),
            ], []);
        }

        $story = $this->stories->forOrgan($organ, $this->locale)->story;
        $needs = $story instanceof OrganStory ? LocalizedJson::field($story, 'needs', $this->locale) : null;
        $lines = [];

        foreach (is_array($needs) ? array_slice($needs, 0, 5) : [] as $need) {
            if (is_array($need) && is_string($need['title'] ?? null) && $need['title'] !== '') {
                $detail = is_string($need['detail'] ?? null) ? $need['detail'] : '';
                $lines[] = "- **{$need['title']}:** {$detail}";
            }
        }

        if ($lines === []) {
            return null;
        }

        return $this->composed(TutorIntent::KeepHealthy, [
            $this->p('healthy.general', ['organ' => $organName])."\n".implode("\n", $lines),
            $this->p('healthy.note'),
        ], []);
    }

    /**
     * Conditions that target this structure first, the rest after.
     *
     * @param  Collection<int, OrganCondition>  $conditions
     * @return Collection<int, OrganCondition>
     */
    private function conditionsFirst(Collection $conditions, ?AnatomicalStructure $structure): Collection
    {
        if (! $structure instanceof AnatomicalStructure) {
            return $conditions;
        }

        $slug = (string) $structure->slug;

        return $conditions->sortBy(static fn (OrganCondition $condition): int => is_string($condition->target_structure)
            && str_ends_with($condition->target_structure, '__'.$slug) ? 0 : 1)->values();
    }

    /**
     * @param  list<string>  $blocks
     * @param  list<array<string, mixed>>  $actions
     */
    private function composed(TutorIntent $intent, array $blocks, array $actions): ComposedAnswer
    {
        $followUps = array_map(
            fn (string $next): string => TutorIntent::from($next)->defaultQuestion($this->locale),
            self::NEXT[$intent->value] ?? [],
        );

        return new ComposedAnswer(
            answer: implode("\n\n", array_values(array_filter($blocks, static fn (string $block): bool => trim($block) !== ''))),
            followUps: $followUps,
            actions: $actions,
        );
    }

    /**
     * A phrase in this locale. `{x|of}` is the Bangla genitive, a no-op in
     * English; under Bangla, digits in filled values become Bangla digits.
     *
     * @param  array<string, string>  $params
     */
    private function p(string $key, array $params = []): string
    {
        $bangla = Phrasebook::isBangla($this->locale);
        $template = ($bangla ? self::BN[$key] ?? null : null) ?? self::EN[$key] ?? $key;

        return (string) preg_replace_callback(
            '/\{([a-z_]+)(?:\|([a-z]+))?\}/',
            static function (array $match) use ($params, $bangla): string {
                if (! array_key_exists($match[1], $params)) {
                    return $match[0];
                }

                $value = $bangla ? BanglaText::digits($params[$match[1]]) : $params[$match[1]];

                return $bangla && ($match[2] ?? '') === 'of' ? BanglaText::genitive($value) : $value;
            },
            $template,
        );
    }

    private function sentences(string $text, int $count): string
    {
        $parts = preg_split('/(?<=[.!?।])\s+/u', trim($text)) ?: [trim($text)];

        return implode(' ', array_slice($parts, 0, $count));
    }

    private function idOf(AnatomicalStructure $structure): string
    {
        return (string) $structure->getKey();
    }

    private function nameOf(Organ|AnatomicalStructure $model): string
    {
        $name = $model->translated('name', $this->locale);

        return is_string($name) && trim($name) !== '' ? $name : (string) $model->name;
    }

    private function field(Organ|AnatomicalStructure $model, string $field): ?string
    {
        $value = $model->translated($field, $this->locale);

        if (! is_string($value) || trim($value) === '') {
            $value = $model->getAttribute($field);
        }

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    private function string(Model $model, string $field): string
    {
        $value = method_exists($model, 'translated') ? $model->translated($field, $this->locale) : null;

        if (! is_string($value) || $value === '') {
            $value = $model->getAttribute($field);
        }

        return is_string($value) ? $value : '';
    }
}
