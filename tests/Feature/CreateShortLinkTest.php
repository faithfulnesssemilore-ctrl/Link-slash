<?php

use App\Models\ShortLink;
use App\Models\User;
use App\Services\ShortLinkService;

test('it creates a short link owned by the authenticated user', function () {
    config()->set('shortener.cache_store', 'array');
    $owner = User::factory()->create();

    $link = app(ShortLinkService::class)->create(
        $owner,
        'https://example.com/products/123',
    );

    expect($link->user_id)->toBe($owner->id)
        ->and($link->code)->toMatch('/^[0-9A-Za-z]{8}$/')
        ->and($link->destination_url)->toBe('https://example.com/products/123')
        ->and($link->status)->toBe(ShortLink::STATUS_ACTIVE);

    $this->assertDatabaseHas('short_links', [
        'id' => $link->id,
        'user_id' => $owner->id,
    ]);
});

test('authenticated users can create links through the dashboard flow', function () {
    config()->set('shortener.cache_store', 'array');
    $owner = User::factory()->create();

    $response = $this->actingAs($owner)->post(route('links.store'), [
        'destination_url' => 'https://example.com/articles/one',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertDatabaseHas('short_links', [
        'user_id' => $owner->id,
        'destination_url' => 'https://example.com/articles/one',
    ]);
});

test('guests cannot create links', function () {
    $this->post(route('links.store'), [
        'destination_url' => 'https://example.com',
    ])->assertRedirect(route('login'));
});

test('guests can create persistent public short links', function () {
    $response = $this->postJson(route('shorten.public'), [
        'urls' => ['https://example.com/public-page'],
    ]);

    $response->assertCreated()
        ->assertJsonPath('links.0.destination_url', 'https://example.com/public-page');

    $code = $response->json('links.0.code');
    $this->assertDatabaseHas('short_links', [
        'code' => $code,
        'user_id' => null,
        'destination_url' => 'https://example.com/public-page',
    ]);

    $this->get(route('short.redirect', ['code' => $code]))
        ->assertRedirect('https://example.com/public-page')
        ->assertStatus(302);
});

test('public bulk shortening is limited to ten URLs per request', function () {
    $response = $this->postJson(route('shorten.public'), [
        'urls' => array_fill(0, 11, 'https://example.com/page'),
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors('urls');
    $this->assertDatabaseCount('short_links', 0);
});

test('authenticated users can reserve an eight-character custom code', function () {
    $owner = User::factory()->create();

    $this->actingAs($owner)->postJson(route('shorten.public'), [
        'urls' => ['https://example.com/custom'],
        'custom_code' => 'Custom01',
    ])->assertCreated()
        ->assertJsonPath('links.0.code', 'Custom01');

    $this->assertDatabaseHas('short_links', [
        'code' => 'Custom01',
        'user_id' => $owner->id,
    ]);
});

test('guests cannot reserve custom codes', function () {
    $this->postJson(route('shorten.public'), [
        'urls' => ['https://example.com/custom'],
        'custom_code' => 'Custom01',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('custom_code');
});

test('private destinations are rejected', function () {
    $owner = User::factory()->create();

    $this->actingAs($owner)->post(route('links.store'), [
        'destination_url' => 'http://127.0.0.1/admin',
    ])->assertSessionHasErrors('destination_url');
});

test('unsupported URL schemes are rejected', function () {
    $owner = User::factory()->create();

    $this->actingAs($owner)->post(route('links.store'), [
        'destination_url' => 'javascript:alert(1)',
    ])->assertSessionHasErrors('destination_url');
});

test('past expiration dates are rejected', function () {
    $owner = User::factory()->create();

    $this->actingAs($owner)->post(route('links.store'), [
        'destination_url' => 'https://example.com',
        'expires_at' => now()->subDay()->toDateTimeString(),
    ])->assertSessionHasErrors('expires_at');
});
