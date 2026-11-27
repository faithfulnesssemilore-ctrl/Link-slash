<?php

namespace Database\Seeders;

use App\Models\LinkDailyAnalytics;
use App\Models\ShortLink;
use Illuminate\Database\Seeder;

class LinkDailyAnalyticsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $shortLink = ShortLink::query()->where('code', 'aB82xYz1')->firstOrFail();

        LinkDailyAnalytics::query()->firstOrCreate(
            [
                'short_link_id' => $shortLink->id,
                'date' => today()->toDateString(),
            ],
            [
                'total_clicks' => 1,
                'desktop_clicks' => 1,
            ],
        );
    }
}
