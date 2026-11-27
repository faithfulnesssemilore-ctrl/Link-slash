<?php

use App\Jobs\RecordClickEvent;
use App\Models\ShortLink;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    config()->set('shortener.cache_store', 'array');
});

test('active short links redirect temporarily and dispatch analytics', function () {
    Bus::fake();
    $link = ShortLink::factory()->create(['destination_url' => 'https://example.com/target']);

    $response = $this->get(route('short.redirect', ['code' => $link->code]));

    $response->assertRedirect('https://example.com/target')
        ->assertStatus(302);
    Bus::assertDispatched(
        RecordClickEvent::class,
        fn (RecordClickEvent $job): bool => $job->connection === 'database' && $job->queue === 'analytics',
    );
});

test('unknown short codes return 404', function () {
    $this->get(route('short.redirect', ['code' => 'notFound']))->assertNotFound();
});

test('unknown short codes remain 404 when the rate limiter is unavailable', function () {
    RateLimiter::shouldReceive('tooManyAttempts')->once()->andThrow(new RuntimeException('redis unavailable'));
    Log::shouldReceive('warning')->once();

    $this->get(route('short.redirect', ['code' => 'Missing1']))->assertNotFound();
});

test('disabled short links return 410', function () {
    $link = ShortLink::factory()->create(['status' => ShortLink::STATUS_DISABLED]);

    $this->get(route('short.redirect', ['code' => $link->code]))->assertStatus(410);
});

test('expired short links return 410', function () {
    $link = ShortLink::factory()->create(['expires_at' => now()->subMinute()]);

    $this->get(route('short.redirect', ['code' => $link->code]))->assertStatus(410);
});

test('an expired cached link still returns 410', function () {
    $link = ShortLink::factory()->create(['expires_at' => now()->addHour()]);
    Cache::store('array')->put('shortener:v1:resolve:'.$link->code, [
        'found' => true,
        'id' => $link->id,
        'destination_url' => $link->destination_url,
        'status' => ShortLink::STATUS_ACTIVE,
        'expires_at' => now()->subMinute()->toIso8601String(),
    ], 60);

    $this->get(route('short.redirect', ['code' => $link->code]))->assertStatus(410);
});

test('queue submission failure does not break a valid redirect', function () {
    $link = ShortLink::factory()->create();
    Bus::shouldReceive('dispatch')->once()->andThrow(new RuntimeException('queue unavailable'));
    Log::shouldReceive('warning')->once();

    $this->get(route('short.redirect', ['code' => $link->code]))
        ->assertRedirect($link->destination_url)
        ->assertStatus(302);

    $this->assertDatabaseCount('click_events', 0);
});

test('codes are case sensitive', function () {
    $lowercaseLink = ShortLink::factory()->create(['code' => 'abcdefgh']);
    $uppercaseLink = ShortLink::factory()->create(['code' => 'ABCDEFGH']);

    $this->get(route('short.redirect', ['code' => $lowercaseLink->code]))
        ->assertRedirect($lowercaseLink->destination_url);
    $this->get(route('short.redirect', ['code' => $uppercaseLink->code]))
        ->assertRedirect($uppercaseLink->destination_url);
});

test('invalid short code formats do not match the redirect route', function () {
    $this->get('/short')->assertNotFound();
});
