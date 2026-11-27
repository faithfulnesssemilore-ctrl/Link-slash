<?php

use App\Models\ShortLink;
use App\Models\User;

test('owners can update a link without changing its code', function () {
    config()->set('shortener.cache_store', 'array');
    $owner = User::factory()->create();
    $link = ShortLink::factory()->for($owner, 'owner')->create();
    $originalCode = $link->code;

    $response = $this->actingAs($owner)->patch(route('links.update', $link), [
        'destination_url' => 'https://example.com/new-location',
        'expires_at' => null,
    ]);

    $response->assertRedirect();
    expect($link->refresh()->destination_url)->toBe('https://example.com/new-location')
        ->and($link->code)->toBe($originalCode);
});

test('owners can disable a link', function () {
    config()->set('shortener.cache_store', 'array');
    $owner = User::factory()->create();
    $link = ShortLink::factory()->for($owner, 'owner')->create();

    $response = $this->actingAs($owner)->post(route('links.disable', $link));

    $response->assertRedirect();
    expect($link->refresh()->status)->toBe(ShortLink::STATUS_DISABLED);
});
