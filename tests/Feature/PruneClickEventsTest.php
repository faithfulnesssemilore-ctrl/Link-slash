<?php

use App\Models\ClickEvent;
use App\Models\ShortLink;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;

test('it prunes only click events outside the retention period', function () {
    config()->set('shortener.click_retention_days', 30);
    $link = ShortLink::factory()->create();
    $oldEvent = ClickEvent::factory()->for($link, 'shortLink')->create([
        'occurred_at' => CarbonImmutable::now('UTC')->subDays(31),
    ]);
    $recentEvent = ClickEvent::factory()->for($link, 'shortLink')->create([
        'occurred_at' => CarbonImmutable::now('UTC')->subDays(29),
    ]);

    Artisan::call('shortener:prune-click-events');

    $this->assertDatabaseMissing('click_events', ['id' => $oldEvent->id]);
    $this->assertDatabaseHas('click_events', ['id' => $recentEvent->id]);
});
