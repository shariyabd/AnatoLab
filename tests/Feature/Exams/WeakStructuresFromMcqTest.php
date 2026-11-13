<?php

declare(strict_types=1);

use App\Models\AnatomicalStructure;
use App\Models\User;
use Tests\Support\ExamFixture;

/*
| A missed MCQ that asks about a structure (correct_structure_id is its mastery
| attribution, as on every AI practice question) names that structure among the
| result's weak structures, so "Add to flashcards" has something to add.
*/

it('lists the structure behind a missed MCQ as a weak structure', function (): void {
    $this->actingAs(User::factory()->create());
    $fixture = ExamFixture::organ('heart', mcq: 5, spatial: 0, short: 0);
    $structure = AnatomicalStructure::factory()->published()->for($fixture->organ)->create(['name' => 'Left Ventricle']);

    foreach ($fixture->mcq as $question) {
        $question->update(['correct_structure_id' => $structure->getKey()]);
    }

    $id = $this->postJson('/api/v1/assessments', ExamFixture::startBody(['question_count' => 5]))
        ->assertCreated()
        ->json('data.id');

    foreach ($fixture->mcq as $index => $question) {
        $this->postJson("/api/v1/assessments/{$id}/answers", [
            'question_id' => $question->id,
            ...($index < 2 ? $fixture->wrongBody($question) : $fixture->rightBody($question)),
        ])->assertOk();
    }

    $this->postJson("/api/v1/assessments/{$id}/submit")
        ->assertOk()
        ->assertJsonPath('data.weakStructures.0.id', (string) $structure->getKey())
        ->assertJsonPath('data.weakStructures.0.name', 'Left Ventricle')
        ->assertJsonPath('data.weakStructures.0.missed', 2);
});
