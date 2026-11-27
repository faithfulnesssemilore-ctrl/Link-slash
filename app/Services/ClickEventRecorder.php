<?php

namespace App\Services;

use App\Jobs\RecordClickEvent;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ClickEventRecorder
{
    public function record(int $linkId, Request $request, CarbonImmutable $occurredAt): void
    {
        $eventId = Str::uuid()->toString();
        $referrer = $request->headers->get('referer');
        $referrerHost = is_string($referrer) ? parse_url($referrer, PHP_URL_HOST) : null;
        $countryCode = $request->attributes->get('country_code');
        $countryCode = is_string($countryCode) && preg_match('/^[A-Za-z]{2}$/D', $countryCode) === 1
            ? strtoupper($countryCode)
            : null;

        try {
            Bus::dispatch((new RecordClickEvent(
                eventId: $eventId,
                shortLinkId: $linkId,
                occurredAt: $occurredAt->utc(),
                referrerHost: is_string($referrerHost) ? substr($referrerHost, 0, 255) : null,
                deviceType: $this->deviceType($request->userAgent() ?? ''),
                countryCode: $countryCode,
            ))
                ->onConnection((string) config('shortener.analytics_connection', 'database'))
                ->onQueue((string) config('shortener.analytics_queue', 'analytics')));
        } catch (Throwable $exception) {
            Log::warning('Click analytics could not be queued.', [
                'event_id' => $eventId,
                'short_link_id' => $linkId,
                'exception' => $exception::class,
            ]);
        }
    }

    private function deviceType(string $userAgent): string
    {
        $userAgent = strtolower($userAgent);

        if ($userAgent === '') {
            return 'unknown';
        }

        if (preg_match('/ipad|tablet|kindle|silk/', $userAgent) === 1) {
            return 'tablet';
        }

        if (preg_match('/mobile|iphone|ipod|android.*mobile|windows phone/', $userAgent) === 1) {
            return 'mobile';
        }

        return 'desktop';
    }
}
