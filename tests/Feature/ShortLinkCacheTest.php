<?php

use App\Models\ShortLink;
use App\Services\ShortLinkService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    config()->set('shortener.cache_store', 'array');
});

test('a cache miss resolves from the database and fills the cache', function () {
    $link = ShortLink::factory()->create();

    $result = app(ShortLinkService::class)->resolve($link->code);

    expect($result)
        ->toMatchArray([
            'found' => true,
            'id' => $link->id,
            'destination_url' => $link->destination_url,
            'status' => ShortLink::STATUS_ACTIVE,
        ])
        ->and(Cache::store('array')->get('shortener:v1:resolve:'.$link->code))
        ->toMatchArray(['found' => true, 'id' => $link->id]);
});

test('a warm cache hit does not query the database', function () {
    $link = ShortLink::factory()->create();
    Cache::store('array')->put('shortener:v1:resolve:'.$link->code, [
        'found' => true,
        'id' => $link->id,
        'destination_url' => $link->destination_url,
        'status' => ShortLink::STATUS_ACTIVE,
        'expires_at' => null,
    ], 60);
    $queries = 0;

    DB::listen(function () use (&$queries): void {
        $queries++;
    });

    $result = app(ShortLinkService::class)->resolve($link->code);

    expect($result['destination_url'])->toBe($link->destination_url)
        ->and($queries)->toBe(0);
});

test('unknown codes receive a negative cache entry', function () {
    expect(app(ShortLinkService::class)->resolve('Missing1'))->toBeNull()
        ->and(Cache::store('array')->get('shortener:v1:resolve:Missing1'))->toBe(['found' => false]);
});

test('cache failure falls back to the database', function () {
    $link = ShortLink::factory()->create();
    config()->set('shortener.cache_store', 'unavailable');

    expect(app(ShortLinkService::class)->resolve($link->code)['destination_url'])
        ->toBe($link->destination_url);
});
