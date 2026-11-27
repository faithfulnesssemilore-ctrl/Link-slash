<?php

namespace Database\Seeders;

use App\Models\ShortLink;
use App\Models\User;
use Illuminate\Database\Seeder;

class ShortLinkSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $owner = User::query()->where('email', 'test@example.com')->firstOrFail();

        ShortLink::query()->firstOrCreate(
            ['code' => 'aB82xYz1'],
            [
                'user_id' => $owner->id,
                'destination_url' => 'https://example.com',
                'status' => ShortLink::STATUS_ACTIVE,
            ],
        );
    }
}
