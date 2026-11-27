<?php

use App\Models\LinkDailyAnalytics;
use App\Models\ShortLink;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('dashboard shows seven-day click totals and QR action for active links', function () {
    $user = User::factory()->create();
    $link = ShortLink::factory()->for($user, 'owner')->create(['code' => 'QrCode01']);
    LinkDailyAnalytics::factory()->create([
        'short_link_id' => $link->id,
        'date' => now('UTC')->toDateString(),
        'total_clicks' => 4,
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('Daily clicks over the last seven days: 0, 0, 0, 0, 0, 0, 4')
        ->assertSee('Show QR code for QrCode01');
});
