<?php

namespace Database\Seeders;

use App\Models\ClickEvent;
use App\Models\ShortLink;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class ClickEventSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $shortLink = ShortLink::query()->where('code', 'aB82xYz1')->firstOrFail();

        ClickEvent::query()->firstOrCreate(
            ['event_id' => '0f22f81e-2929-4a56-8176-3a4bce2ef39c'],
            [
                'short_link_id' => $shortLink->id,
                'occurred_at' => CarbonImmutable::now(),
                'referrer_host' => 'example.com',
                'device_type' => 'desktop',
            ],
        );
    }
}
