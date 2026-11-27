<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use LogicException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);
        $this->assertProductionConfiguration();

        RateLimiter::for('link-management', function (Request $request): Limit {
            return Limit::perMinute((int) config('shortener.link_management_per_minute', 30))
                ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()));
        });

        RateLimiter::for('public-shortening', function (Request $request): Limit {
            return Limit::perMinute((int) config('shortener.public_create_per_minute', 10))
                ->by('public-shortening:'.$request->ip());
        });

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    private function assertProductionConfiguration(): void
    {
        if (! app()->isProduction() || app()->runningInConsole()) {
            return;
        }

        $appUrl = (string) config('app.url');
        $appHost = parse_url($appUrl, PHP_URL_HOST);
        $allowedHosts = (array) config('app.allowed_hosts', []);
        $invalidSettings = [];

        if (! is_string(config('app.key')) || config('app.key') === '') {
            $invalidSettings[] = 'APP_KEY';
        }

        if (config('app.debug')) {
            $invalidSettings[] = 'APP_DEBUG=false';
        }

        if (parse_url($appUrl, PHP_URL_SCHEME) !== 'https') {
            $invalidSettings[] = 'APP_URL=https';
        }

        if (! is_string($appHost) || ! in_array($appHost, $allowedHosts, true)) {
            $invalidSettings[] = 'APP_ALLOWED_HOSTS includes APP_URL host';
        }

        if (! config('session.encrypt') || ! config('session.secure')) {
            $invalidSettings[] = 'SESSION_ENCRYPT=true and SESSION_SECURE_COOKIE=true';
        }

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            $invalidSettings[] = 'production MAIL_MAILER';
        }

        if ($invalidSettings !== []) {
            throw new LogicException('Invalid production configuration: '.implode(', ', $invalidSettings));
        }
    }
}
