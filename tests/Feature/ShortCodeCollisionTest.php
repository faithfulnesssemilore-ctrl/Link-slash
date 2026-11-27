<?php

use App\Exceptions\ShortCodeAllocationException;
use App\Models\ShortLink;
use App\Models\User;
use App\Services\ShortCodeGenerator;
use App\Services\ShortLinkService;
use Mockery\MockInterface;

test('it retries a duplicate code and saves only the successful candidate', function () {
    config()->set('shortener.cache_store', 'array');
    ShortLink::factory()->create(['code' => 'Taken001']);
    $generator = Mockery::mock(ShortCodeGenerator::class, function (MockInterface $mock): void {
        $mock->shouldReceive('generate')
            ->twice()
            ->with(8)
            ->andReturn('Taken001', 'Next0001');
    });
    $this->app->instance(ShortCodeGenerator::class, $generator);

    $link = app(ShortLinkService::class)->create(User::factory()->create(), 'https://example.com');

    expect($link->code)->toBe('Next0001')
        ->and(ShortLink::query()->count())->toBe(2);
});

test('it throws after exhausting duplicate-code retries', function () {
    config()->set('shortener.cache_store', 'array');
    ShortLink::factory()->create(['code' => 'Taken001']);
    $generator = Mockery::mock(ShortCodeGenerator::class, function (MockInterface $mock): void {
        $mock->shouldReceive('generate')
            ->times(5)
            ->with(8)
            ->andReturn('Taken001');
    });
    $this->app->instance(ShortCodeGenerator::class, $generator);

    expect(fn () => app(ShortLinkService::class)->create(
        User::factory()->create(),
        'https://example.com',
    ))->toThrow(ShortCodeAllocationException::class);

    expect(ShortLink::query()->count())->toBe(1);
});
