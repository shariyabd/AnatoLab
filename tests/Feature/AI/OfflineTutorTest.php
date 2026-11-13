<?php

declare(strict_types=1);

use App\Enums\KnowledgeDocumentStatus;
use App\Enums\StructureRelationType;
use App\Models\AnatomicalStructure;
use App\Models\ConversationMessage;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use App\Models\Organ;
use App\Models\StructureRelation;
use App\Models\User;

/*
| Offline grounded answers — handover 18 §2.4, W2-AI-BE item 4.
|
| With AI_PROVIDER=null (pinned in phpunit.xml) the tutor composes its reply
| from the database: curated fields, published relations, organ editorial and
| corpus excerpts, in light Markdown, led by the fact the question asks for.
*/

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());

    $this->heart = Organ::factory()->published()->create([
        'slug' => 'heart',
        'name' => 'Heart',
        'scientific_name' => 'Cor',
        'description' => 'A four-chambered muscular pump. It beats about 100,000 times a day.',
        'tagline' => 'The body\'s tireless four-chambered pump.',
        'key_facts' => [['icon' => 'heart', 'label' => 'Weight', 'value' => 'About 300 g']],
        'did_you_know' => 'The heart has its own electrical system.',
    ]);

    $this->ventricle = AnatomicalStructure::factory()->published()->for($this->heart)->create([
        'name' => 'Left Ventricle',
        'ta_term' => 'Ventriculus sinister',
        'description' => 'The lower left chamber. Its wall is roughly three times thicker than the right ventricle\'s.',
        'function' => 'Ejects oxygenated blood through the aortic valve into the aorta.',
        'location' => 'Lower left of the heart, running down to the apex.',
    ]);

    $this->aorta = AnatomicalStructure::factory()->published()->for($this->heart)->create([
        'name' => 'Aorta',
        'ta_term' => 'Aorta',
        'function' => 'Carries oxygenated blood out of the left ventricle to the body.',
        'location' => 'Arches over the top of the heart.',
    ]);

    StructureRelation::factory()->create([
        'structure_id' => $this->ventricle->id,
        'related_structure_id' => $this->aorta->id,
        'relation_type' => StructureRelationType::FlowsInto,
    ]);
});

function offlineTutorAsk(array $body, string $task = 'ask'): Illuminate\Testing\TestResponse
{
    return test()->postJson("/api/v1/ai/tutor/{$task}", $body)->assertOk()->assertJsonPath('data.source', 'offline');
}

it('leads with the function when asked what a structure does', function (): void {
    $answer = offlineTutorAsk(['question' => 'What does it do?', 'structureId' => $this->ventricle->id])->json('data.answer');

    expect($answer)
        ->toStartWith('**Left Ventricle** · *Ventriculus sinister*')
        ->toContain('**What it does:** Ejects oxygenated blood through the aortic valve into the aorta.')
        ->toContain('- **Location:** Lower left of the heart')
        ->toContain('- **Connections:** flows into **Aorta**');
});

it('leads with the location when asked where', function (): void {
    $answer = offlineTutorAsk(['question' => 'Where is it located?', 'structureId' => $this->ventricle->id])->json('data.answer');

    expect($answer)->toContain('**Where it is:** Lower left of the heart')
        ->toContain('- **Function:**');
});

it('answers a connection question from the published relations', function (): void {
    $answer = offlineTutorAsk(['question' => 'What is it connected to?', 'structureId' => $this->ventricle->id])->json('data.answer');

    expect($answer)->toContain('**How it connects:** the Left Ventricle flows into **Aorta**.');
});

it('answers a naming question with the Terminologia Anatomica term', function (): void {
    $answer = offlineTutorAsk(['question' => 'What is its Latin name?', 'structureId' => $this->ventricle->id])->json('data.answer');

    expect($answer)->toContain('Its Terminologia Anatomica name is **Ventriculus sinister**');
});

it('finds the curated sentence that answers the question\'s own words', function (): void {
    $answer = offlineTutorAsk(['question' => 'Why is its wall thicker?', 'structureId' => $this->ventricle->id])->json('data.answer');

    expect($answer)->toContain('**In short:** Its wall is roughly three times thicker than the right ventricle\'s.');
});

it('switches subject to a structure the question names', function (): void {
    $answer = offlineTutorAsk(['question' => 'What does the aorta do?', 'organSlug' => 'heart'])->json('data.answer');

    expect($answer)->toStartWith('**Aorta**')
        ->toContain('Carries oxygenated blood out of the left ventricle');
});

it('explains a structure as a Markdown card with follow-ups', function (): void {
    $response = offlineTutorAsk(['structureId' => $this->ventricle->id], 'explain');

    expect($response->json('data.answer'))
        ->toContain('The lower left chamber.')
        ->toContain('- **What it does:**')
        ->toContain('- **Where it is:**')
        ->toContain('- **How it connects:** flows into **Aorta**')
        ->toContain('- **Part of:** the Heart')
        ->and($response->json('data.followUpQuestions'))->not->toBeEmpty();
});

it('answers about an organ from its editorial content', function (): void {
    $answer = offlineTutorAsk(['organSlug' => 'heart'], 'explain')->json('data.answer');

    expect($answer)
        ->toContain('**Heart** · *Cor*')
        ->toContain('The body\'s tireless four-chambered pump.')
        ->toContain('- **Weight:** About 300 g')
        ->toContain('- **Parts to explore:**')
        ->toContain('**Did you know?** The heart has its own electrical system.');
});

it('gives a hint that points without answering', function (): void {
    $answer = offlineTutorAsk(['structureId' => $this->ventricle->id], 'hint')->json('data.answer');

    expect($answer)
        ->toStartWith('**Hint:**')
        ->toContain('lower left of the heart')
        ->toContain('**Aorta**')
        ->toEndWith('?')
        ->not->toContain('Ejects oxygenated blood');
});

it('quotes the indexed corpus and cites it', function (): void {
    $guide = KnowledgeDocument::factory()->create([
        'title' => 'Heart: organ reference guide',
        'status' => KnowledgeDocumentStatus::Indexed,
    ]);
    KnowledgeChunk::factory()->for($guide, 'document')->about($this->heart->id)->create([
        'content' => '## Blood supply The heart muscle is fed by the coronary arteries, which branch from the aorta. '
            .'Blocked coronary arteries starve the muscle of oxygen.',
    ]);

    $response = offlineTutorAsk(['question' => 'What is its blood supply?', 'organSlug' => 'heart']);

    expect($response->json('data.answer'))->toContain('**From the course reference:** The heart muscle is fed by the coronary arteries')
        ->and($response->json('data.sources.0.title'))->toBe('Heart: organ reference guide')
        ->and($response->json('data.sourceNote'))->toBeNull();
});

it('says plainly when it cannot match a question to anything', function (): void {
    $response = offlineTutorAsk(['question' => 'How do rockets fly?']);

    expect($response->json('data.answer'))
        ->toContain('I could not match that question to the course notes.')
        ->toContain('What does the')
        ->and($response->json('data.sources'))->toBe([]);
});

it('stays inside the length ceiling so Markdown is never trimmed', function (): void {
    $answer = offlineTutorAsk(['structureId' => $this->ventricle->id], 'explain')->json('data.answer');

    expect(str_word_count($answer))->toBeLessThanOrEqual((int) config('ai.limits.max_response_words'));
});

it('records the offline source on the stored turn', function (): void {
    $conversationId = offlineTutorAsk(['question' => 'What does it do?', 'structureId' => $this->ventricle->id])
        ->json('data.conversationId');

    $turn = ConversationMessage::query()
        ->where('conversation_id', $conversationId)
        ->where('role', 'assistant')
        ->firstOrFail();

    expect($turn->metadata['source'])->toBe('offline')
        ->and($turn->metadata['model'])->toBe('offline');
});

it('finds a structure from one distinctive word of its name', function (): void {
    $apex = AnatomicalStructure::factory()->published()->for($this->heart)->create([
        'name' => 'Apex of the Heart',
        'location' => 'The blunt lower tip, pointing down and to the left.',
    ]);

    $answer = offlineTutorAsk(['question' => 'Where is the apex?', 'organSlug' => 'heart'])->json('data.answer');

    expect($answer)->toStartWith("**{$apex->name}**")
        ->toContain('**Where it is:** The blunt lower tip');
});

it('does not read an organ name inside a structure name as that structure', function (): void {
    AnatomicalStructure::factory()->published()->for($this->heart)->create(['name' => 'Apex of the Heart']);

    $answer = offlineTutorAsk(['question' => 'Where is the heart?'])->json('data.answer');

    expect($answer)->toStartWith('**Heart**');
});

it('compares the selected structure with a second one the question names', function (): void {
    $response = offlineTutorAsk([
        'question' => 'How is the left ventricle different from the aorta?',
        'structureId' => $this->ventricle->id,
    ]);

    expect($response->json('data.answer'))
        ->toStartWith('**Left Ventricle**')
        ->toContain('**Compared with the Aorta:**')
        ->toContain('carries oxygenated blood out of the left ventricle');

    expect($response->json('data.followUpQuestions.0'))->toBe('What does the Aorta do?');
});

it('does not repeat the function as a bullet when it is already the lead', function (): void {
    $answer = offlineTutorAsk([
        'question' => 'Does it eject oxygenated blood?',
        'structureId' => $this->ventricle->id,
    ])->json('data.answer');

    expect(substr_count($answer, 'Ejects oxygenated blood'))->toBe(1);
});

it('names the part whose job a question describes without naming it', function (): void {
    $answer = offlineTutorAsk(['question' => 'Which part carries blood out to the body?', 'organSlug' => 'heart'])
        ->json('data.answer');

    expect($answer)->toStartWith('**Heart**')
        ->toContain('**The part that does this: Aorta.** Carries oxygenated blood out of the left ventricle');
});
