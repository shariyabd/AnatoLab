<?php

declare(strict_types=1);

use App\Models\Classroom;
use App\Services\Classroom\JoinCodeGenerator;

it('draws codes only from the unambiguous alphabet', function (): void {
    for ($i = 0; $i < 500; $i++) {
        expect(JoinCodeGenerator::randomCode())->toMatch('/^[A-HJ-NP-Z2-9]{8}$/');
    }
});

it('produces unique codes over ten thousand generations', function (): void {
    $codes = [];

    for ($i = 0; $i < 10_000; $i++) {
        $codes[] = JoinCodeGenerator::randomCode();
    }

    expect(array_unique($codes))->toHaveCount(10_000);
});

it('retries when a candidate clashes with an existing class', function (): void {
    $taken = Classroom::factory()->create(['join_code' => 'ABCDEFGH']);
    $candidates = ['ABCDEFGH', 'ZZZZ2345'];

    $generator = new JoinCodeGenerator(static function () use (&$candidates): string {
        return array_shift($candidates);
    });

    expect($generator->generateUniqueCode())->toBe('ZZZZ2345')
        ->and($taken->join_code)->toBe('ABCDEFGH');
});

it('gives up after repeated clashes instead of looping forever', function (): void {
    Classroom::factory()->create(['join_code' => 'ABCDEFGH']);

    $generator = new JoinCodeGenerator(static fn (): string => 'ABCDEFGH');

    $generator->generateUniqueCode();
})->throws(RuntimeException::class);

it('normalises typed codes', function (): void {
    expect(JoinCodeGenerator::normalise(' abcd-2345 '))->toBe('ABCD2345');
});
