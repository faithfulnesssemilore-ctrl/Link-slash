<?php

use App\Jobs\RecordClickEvent;
use App\Models\ClickEvent;
use App\Models\LinkDailyAnalytics;
use App\Models\ShortLink;
use Carbon\CarbonImmutable;

test('it persists click events and aggregates them idempotently', function () {
    $link = ShortLink::factory()->create();
    $job = new RecordClickEvent(
        eventId: '4bf3499e-f171-4a98-9752-e8e43c2ca33e',
        shortLinkId: $link->id,
        occurredAt: CarbonImmutable::parse('2026-11-26 10:00:00', 'UTC'),
        referrerHost: 'example.org',
        deviceType: 'mobile',
    );

    $job->handle();
    $job->handle();

    expect(ClickEvent::query()->where('event_id', $job->eventId)->count())->toBe(1);

    $analytics = LinkDailyAnalytics::query()
        ->where('short_link_id', $link->id)
        ->whereDate('date', '2026-11-26')
        ->firstOrFail();

    expect($analytics->total_clicks)->toBe(1)
        ->and($analytics->mobile_clicks)->toBe(1)
        ->and($analytics->desktop_clicks)->toBe(0);
});
