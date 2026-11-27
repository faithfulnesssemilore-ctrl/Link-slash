<?php

namespace App\Http\Controllers;

use App\Services\ClickEventRecorder;
use App\Services\ShortLinkService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class RedirectController extends Controller
{
    public function __invoke(
        Request $request,
        string $code,
        ShortLinkService $shortLinks,
        ClickEventRecorder $clickEvents,
    ): RedirectResponse {
        $resolved = $shortLinks->resolve($code);

        if ($resolved === null) {
            $this->throttleUnknownCode($request);
            abort(404);
        }

        $expiresAt = $resolved['expires_at'] === null
            ? null
            : CarbonImmutable::parse($resolved['expires_at'])->utc();

        if (
            $resolved['status'] !== 'active'
            || ($expiresAt !== null && $expiresAt->lessThanOrEqualTo(CarbonImmutable::now('UTC')))
        ) {
            abort(410);
        }

        if (config('shortener.analytics_enabled', true)) {
            $clickEvents->record(
                $resolved['id'],
                $request,
                CarbonImmutable::now('UTC'),
            );
        }

        return redirect()->away($resolved['destination_url'], 302);
    }

    private function throttleUnknownCode(Request $request): void
    {
        $key = 'shortener:invalid-code:'.$request->ip();
        $limit = max(1, (int) config('shortener.invalid_code_max_attempts', 120));
        $decaySeconds = max(1, (int) config('shortener.invalid_code_decay_seconds', 60));

        try {
            $tooManyAttempts = RateLimiter::tooManyAttempts($key, $limit);

            if (! $tooManyAttempts) {
                RateLimiter::hit($key, $decaySeconds);
            }
        } catch (Throwable $exception) {
            Log::warning('Invalid short-code rate limiting failed.', [
                'exception' => $exception::class,
            ]);

            return;
        }

        if ($tooManyAttempts) {
            abort(429);
        }
    }
}
