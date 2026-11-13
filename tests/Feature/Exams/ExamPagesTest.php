<?php

declare(strict_types=1);

use App\Models\BodySystem;
use App\Models\Organ;
use App\Models\User;
use Tests\Support\ExamFixture;

/*
| The Inertia pages W2-EXAM-FE renders (component existence is not asserted:
| the Vue pages are built concurrently in another lane).
*/

beforeEach(function (): void {
    $this->student = User::factory()->create();
    $this->actingAs($this->student);
});

it('renders the exams index with scopes, history and stats', function (): void {
    $system = BodySystem::factory()->create(['slug' => 'cardio', 'name' => 'Cardiovascular System']);
    ExamFixture::organ('heart', mcq: 4, spatial: 1, short: 0, system: $system);
    ExamFixture::organ('vessels', mcq: 2, spatial: 0, short: 0, system: $system);
    Organ::factory()->published()->create(['slug' => 'empty']);

    $id = $this->postJson('/api/v1/assessments', ExamFixture::startBody())->json('data.id');
    $this->postJson("/api/v1/assessments/{$id}/submit")->assertOk();
    $this->postJson('/api/v1/assessments', ExamFixture::startBody(['mode' => 'exam']))->assertCreated();

    $this->get('/exams')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Exams/Index', false)
            ->has('scopes.organs', 2)
            ->where('scopes.organs.0.slug', 'heart')
            ->where('scopes.organs.0.name', 'Heart')
            ->where('scopes.organs.0.system', ['slug' => 'cardio', 'name' => 'Cardiovascular System'])
            ->where('scopes.organs.0.questionCount', 5)
            ->has('scopes.organs.0.thumbnailUrl')
            ->has('scopes.organs.0.accentColor')
            ->has('scopes.systems', 1)
            ->where('scopes.systems.0', [
                'slug' => 'cardio',
                'name' => 'Cardiovascular System',
                'organCount' => 2,
                'questionCount' => 7,
            ])
            ->has('history', 2)
            ->has('history.0', fn ($item) => $item
                ->hasAll(['id', 'title', 'mode', 'status', 'percent', 'passed', 'submittedAt', 'questionCount'])
            )
            ->where('stats', [
                'taken' => 1,
                'passed' => 0,
                'averagePercent' => 0,
                'certificates' => 0,
            ])
        );
});

it('renders an empty index for a new student', function (): void {
    $this->get('/exams')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Exams/Index', false)
            ->has('scopes.organs', 0)
            ->has('scopes.systems', 0)
            ->has('history', 0)
            ->where('stats.averagePercent', null)
        );
});

it('renders the paper with the Session prop and OrganDto organs', function (): void {
    ExamFixture::organ('heart', mcq: 5, spatial: 1, short: 0);
    $id = $this->postJson('/api/v1/assessments', ExamFixture::startBody(['question_count' => 6]))->json('data.id');

    $this->get("/exams/{$id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Exams/Take', false)
            ->where('session.id', $id)
            ->where('session.status', 'in_progress')
            ->has('session.questions', 6)
            ->has('session.organs.heart.structures', 1)
            ->where('session.organs.heart.slug', 'heart')
            ->has('session.answers')
        );
});

it('sends an in-progress result request back to the paper, and a finished paper to its result', function (): void {
    ExamFixture::organ('heart', mcq: 5, spatial: 0, short: 0);
    $id = $this->postJson('/api/v1/assessments', ExamFixture::startBody())->json('data.id');

    $this->get("/exams/{$id}/result")->assertRedirect("/exams/{$id}");

    $this->postJson("/api/v1/assessments/{$id}/submit")->assertOk();

    $this->get("/exams/{$id}")->assertRedirect("/exams/{$id}/result");
    $this->get("/exams/{$id}/result")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Exams/Result', false)
            ->where('result.id', $id)
            ->where('result.maxScore', 5)
            ->has('result.review', 5)
            ->where('result.certificate', null)
        );
});

it('404s an unknown session page', function (): void {
    $this->get('/exams/00000000-0000-0000-0000-000000000000')->assertNotFound();
});
