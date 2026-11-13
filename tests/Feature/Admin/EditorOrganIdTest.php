<?php

declare(strict_types=1);

use App\Models\Lesson;
use App\Models\Mission;
use App\Models\Organ;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

/*
| The question, lesson and mission editors seed their organ picker from the
| record's `organ.id`. Without it the picker started empty on every edit and
| a save failed `organ_id` validation until the admin re-picked the organ the
| record already had.
*/

beforeEach(function (): void {
    Cache::flush();
    $this->admin = User::factory()->admin()->create();
    $this->organ = Organ::factory()->published()->create();
});

it('sends the organ id to the question editor', function (): void {
    $question = Question::factory()->create(['organ_id' => $this->organ->getKey()]);

    $this->actingAs($this->admin)
        ->get("/admin/questions/{$question->getKey()}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Questions/Edit')
            ->where('question.organ.id', (string) $this->organ->getKey()));
});

it('sends the organ id to the lesson editor', function (): void {
    $lesson = Lesson::factory()->create(['organ_id' => $this->organ->getKey()]);

    $this->actingAs($this->admin)
        ->get("/admin/lessons/{$lesson->slug}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Lessons/Edit')
            ->where('lesson.organ.id', (string) $this->organ->getKey()));
});

it('sends the organ id to the mission editor', function (): void {
    $mission = Mission::factory()->create(['organ_id' => $this->organ->getKey()]);

    $this->actingAs($this->admin)
        ->get("/admin/missions/{$mission->slug}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Missions/Edit')
            ->where('mission.organ.id', (string) $this->organ->getKey()));
});

it('matches the id the organ picker options use', function (): void {
    $question = Question::factory()->create(['organ_id' => $this->organ->getKey()]);

    $this->actingAs($this->admin)
        ->get("/admin/questions/{$question->getKey()}/edit")
        ->assertInertia(fn (Assert $page) => $page
            ->where('options.organs', fn ($organs): bool => collect($organs)
                ->contains('id', (string) $this->organ->getKey())));
});

it('hands every editor its record unwrapped, not inside `data`', function (): void {
    $question = Question::factory()->create(['organ_id' => $this->organ->getKey()]);

    $this->actingAs($this->admin)
        ->get("/admin/questions/{$question->getKey()}/edit")
        ->assertInertia(fn (Assert $page) => $page
            ->where('question.id', (string) $question->getKey())
            ->missing('question.data'));

    $this->actingAs($this->admin)
        ->get("/admin/organs/{$this->organ->slug}/edit")
        ->assertInertia(fn (Assert $page) => $page
            ->where('organ.slug', $this->organ->slug)
            ->missing('organ.data'));
});
