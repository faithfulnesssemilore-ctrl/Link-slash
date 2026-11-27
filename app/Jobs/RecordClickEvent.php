<?php

namespace App\Jobs;

use App\Models\LinkDailyAnalytics;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class RecordClickEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [1, 5, 15, 60, 180];

    public int $timeout = 30;

    public function __construct(
        public readonly string $eventId,
        public readonly int $shortLinkId,
        public readonly CarbonImmutable $occurredAt,
        public readonly ?string $referrerHost,
        public readonly string $deviceType,
        public readonly ?string $countryCode = null,
    ) {
        $this->onQueue((string) config('shortener.analytics_queue', 'analytics'));
    }

    public function handle(): void
    {
        DB::transaction(function (): void {
            $inserted = DB::table('click_events')->insertOrIgnore([
                'event_id' => $this->eventId,
                'short_link_id' => $this->shortLinkId,
                'occurred_at' => $this->occurredAt->utc()->format('Y-m-d H:i:s.u'),
                'referrer_host' => $this->referrerHost,
                'device_type' => in_array($this->deviceType, ['mobile', 'desktop', 'tablet'], true)
                    ? $this->deviceType
                    : 'unknown',
                'country_code' => $this->countryCode,
                'created_at' => CarbonImmutable::now('UTC'),
            ]);

            if ($inserted === 0) {
                return;
            }

            $date = $this->occurredAt->utc()->toDateString();
            $analytics = LinkDailyAnalytics::query()
                ->where('short_link_id', $this->shortLinkId)
                ->whereDate('date', $date)
                ->lockForUpdate()
                ->first();
            $deviceColumn = match ($this->deviceType) {
                'mobile' => 'mobile_clicks',
                'desktop' => 'desktop_clicks',
                'tablet' => 'tablet_clicks',
                default => 'unknown_clicks',
            };

            if ($analytics === null) {
                LinkDailyAnalytics::query()->create([
                    'short_link_id' => $this->shortLinkId,
                    'date' => $date,
                    'total_clicks' => 1,
                    $deviceColumn => 1,
                ]);

                return;
            }

            $analytics->increment('total_clicks');
            $analytics->increment($deviceColumn);
        }, attempts: 3);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Click analytics job failed.', [
            'event_id' => $this->eventId,
            'short_link_id' => $this->shortLinkId,
            'exception' => $exception::class,
        ]);
    }
}
