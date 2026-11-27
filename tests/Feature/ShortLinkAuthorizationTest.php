<?php

use App\Models\ShortLink;
use App\Models\User;

test('guests cannot view the links dashboard', function () {
    $this->get(route('links.index'))->assertRedirect(route('login'));
});

test('users cannot update another users link', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $link = ShortLink::factory()->for($owner, 'owner')->create();

    $this->actingAs($otherUser)
        ->patch(route('links.update', $link), [
            'destination_url' => 'https://example.com/changed',
        ])
        ->assertForbidden();

    expect($link->refresh()->destination_url)->not->toBe('https://example.com/changed');
});

test('users cannot disable another users link', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $link = ShortLink::factory()->for($owner, 'owner')->create();

    $this->actingAs($otherUser)
        ->post(route('links.disable', $link))
        ->assertForbidden();

    expect($link->refresh()->status)->toBe(ShortLink::STATUS_ACTIVE);
});

test('the dashboard only lists links owned by the authenticated user', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownedLink = ShortLink::factory()->for($owner, 'owner')->create();
    $otherLink = ShortLink::factory()->for($otherUser, 'owner')->create();

    $response = $this->actingAs($owner)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee($ownedLink->code)
        ->assertDontSee($otherLink->code);
});
