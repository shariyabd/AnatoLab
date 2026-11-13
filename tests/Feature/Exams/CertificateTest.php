<?php

declare(strict_types=1);

use App\Models\Certificate;
use App\Models\User;
use Tests\Support\ExamFixture;

/*
| Passing an exam-mode session of at least ten questions issues a certificate
| with a public, human-readable verification code.
*/

beforeEach(function (): void {
    $this->student = User::factory()->create(['name' => 'Ada Lovelace']);
    $this->actingAs($this->student);
    $this->fixture = ExamFixture::organ('heart', mcq: 12, spatial: 0, short: 0);
});

function sitExam(object $test, string $mode, int $count, int $right): Illuminate\Testing\TestResponse
{
    $id = $test->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => $mode,
        'question_count' => $count,
        'timed' => $mode === 'exam',
    ]))->json('data.id');

    $asked = collect($test->getJson("/api/v1/assessments/{$id}")->json('data.questions'))->pluck('id');

    foreach ($asked as $index => $questionId) {
        $question = collect($test->fixture->all())->firstWhere('id', (int) $questionId);

        $test->postJson("/api/v1/assessments/{$id}/answers", [
            'question_id' => $question->id,
            ...($index < $right ? $test->fixture->rightBody($question) : $test->fixture->wrongBody($question)),
            'time_spent_ms' => 100,
            'hint_used' => false,
        ])->assertOk();
    }

    return $test->postJson("/api/v1/assessments/{$id}/submit")->assertOk();
}

it('issues a certificate for a passed exam of ten or more questions', function (): void {
    $response = sitExam($this, 'exam', 10, 8)
        ->assertJsonPath('data.passed', true)
        ->assertJsonPath('data.percent', 80);

    $certificate = Certificate::query()->sole();

    expect($certificate->code)->toMatch('/^ANAT-[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}$/')
        ->and($certificate->holder_name)->toBe('Ada Lovelace')
        ->and($certificate->scope_label)->toBe('Heart')
        ->and($certificate->user_id)->toBe($this->student->id)
        ->and($response->json('data.certificate.code'))->toBe($certificate->code)
        ->and($response->json('data.certificate.url'))->toBe(route('certificates.show', $certificate->code));

    $this->getJson('/api/v1/assessments')->assertOk();
});

it('issues no certificate for a failed exam, a practice round or a short exam', function (string $mode, int $count, int $right): void {
    sitExam($this, $mode, $count, $right)->assertJsonPath('data.certificate', null);

    expect(Certificate::query()->count())->toBe(0);
})->with([
    'failed exam' => ['exam', 10, 6],
    'passed practice' => ['practice', 10, 10],
    'passed short exam' => ['exam', 9, 9],
]);

it('issues exactly one certificate however often the result is read', function (): void {
    $id = sitExam($this, 'exam', 10, 10)->json('data.id');

    $this->postJson("/api/v1/assessments/{$id}/submit")->assertOk();
    $this->getJson("/api/v1/assessments/{$id}/result")->assertOk();

    expect(Certificate::query()->count())->toBe(1);
});

it('verifies a certificate publicly, without login', function (): void {
    sitExam($this, 'exam', 10, 10);
    $certificate = Certificate::query()->sole();
    auth()->logout();

    $this->get("/certificates/{$certificate->code}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Certificates/Show', false)
            ->where('certificate.code', $certificate->code)
            ->where('certificate.title', 'Heart exam')
            ->where('certificate.scopeLabel', 'Heart')
            ->where('certificate.percent', 100)
            ->where('certificate.holderName', 'Ada Lovelace')
            ->where('certificate.verified', true)
            ->has('certificate.issuedAt')
            ->missing('certificate.email')
        );

    // Codes are case-insensitive for a human typing one in.
    $this->get('/certificates/'.strtolower($certificate->code))->assertOk();
});

it('404s an unknown certificate code', function (string $code): void {
    auth()->logout();

    $this->get("/certificates/{$code}")
        ->assertNotFound()
        ->assertInertia(fn ($page) => $page
            ->component('Certificates/Show')
            ->where('certificate', null)
            ->where('code', strtoupper($code)));
})->with(['ANAT-AAAA-AAAA', 'nonsense']);

it('ignores a client-supplied title, so a certificate names only what was examined', function (): void {
    $id = $this->postJson('/api/v1/assessments', ExamFixture::startBody([
        'mode' => 'exam',
        'timed' => true,
        'question_count' => 10,
        'title' => 'Board-Certified Cardiologist (MD)',
    ]))->assertCreated()
        ->assertJsonPath('data.title', 'Heart exam')
        ->json('data.id');

    foreach (collect($this->getJson("/api/v1/assessments/{$id}")->json('data.questions'))->pluck('id') as $questionId) {
        $question = collect($this->fixture->all())->firstWhere('id', (int) $questionId);

        $this->postJson("/api/v1/assessments/{$id}/answers", [
            'question_id' => $question->id,
            ...$this->fixture->rightBody($question),
            'time_spent_ms' => 100,
            'hint_used' => false,
        ])->assertOk();
    }

    $this->postJson("/api/v1/assessments/{$id}/submit")->assertOk();

    expect(Certificate::query()->sole()->title)->toBe('Heart exam');
});
