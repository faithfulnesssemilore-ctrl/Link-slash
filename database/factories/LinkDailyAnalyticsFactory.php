<?php

namespace Database\Factories;

use App\Models\LinkDailyAnalytics;
use App\Models\ShortLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LinkDailyAnalytics>
 */
class LinkDailyAnalyticsFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'short_link_id' => ShortLink::factory(),
            'date' => today()->toDateString(),
            'total_clicks' => 0,
            'mobile_clicks' => 0,
            'desktop_clicks' => 0,
            'tablet_clicks' => 0,
            'unknown_clicks' => 0,
        ];
    }
}
