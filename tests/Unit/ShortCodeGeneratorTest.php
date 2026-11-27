<?php

use App\Services\ShortCodeGenerator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

test('it generates base62 codes of the requested length', function () {
    $generator = new ShortCodeGenerator;

    $code = $generator->generate();
    $longerCode = $generator->generate(13);

    expect($code)->toHaveLength(8)
        ->and($code)->toMatch('/^[0-9A-Za-z]{8}$/')
        ->and($longerCode)->toHaveLength(13)
        ->and($longerCode)->toMatch('/^[0-9A-Za-z]{13}$/');
});

test('different calls can produce different codes', function () {
    $generator = new ShortCodeGenerator;
    $codes = array_map(fn (): string => $generator->generate(), range(1, 10));

    expect(count(array_unique($codes)))->toBeGreaterThan(1);
});

test('it rejects invalid lengths', function () {
    $generator = new ShortCodeGenerator;

    expect(fn () => $generator->generate(0))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $generator->generate(-1))->toThrow(InvalidArgumentException::class);
});

test('it does not query the database', function () {
    $queries = 0;

    DB::listen(function () use (&$queries): void {
        $queries++;
    });

    (new ShortCodeGenerator)->generate();

    expect($queries)->toBe(0);
});
