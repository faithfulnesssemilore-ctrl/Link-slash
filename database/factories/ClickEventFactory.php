<?php

namespace Database\Factories;

use App\Models\ClickEvent;
use App\Models\ShortLink;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ClickEvent>
 */
class ClickEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Str::uuid()->toString(),
            'short_link_id' => ShortLink::factory(),
            'occurred_at' => now(),
            'referrer_host' => fake()->domainName(),
            'device_type' => fake()->randomElement(['mobile', 'desktop', 'tablet', 'unknown']),
            'country_code' => null,
        ];
    }
}
