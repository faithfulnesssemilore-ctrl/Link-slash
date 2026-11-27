<?php

namespace App\Services;

use App\Exceptions\ShortCodeAllocationException;
use App\Models\ShortLink;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class ShortLinkService
{
    public function __construct(private ShortCodeGenerator $codeGenerator) {}

    public function create(
        ?User $owner,
        string $destinationUrl,
        ?CarbonImmutable $expiresAt = null,
        ?string $customCode = null,
    ): ShortLink {
        $destinationUrl = $this->validateDestination($destinationUrl, $expiresAt);
        $attemptLimit = max(1, (int) config('shortener.code_attempts', 5));
        $codeLength = max(1, (int) config('shortener.code_length', 8));

        for ($attempt = 1; $attempt <= $attemptLimit; $attempt++) {
            $code = $customCode ?? $this->codeGenerator->generate($codeLength);

            try {
                return DB::transaction(function () use ($owner, $destinationUrl, $expiresAt, $code): ShortLink {
                    $shortLink = ShortLink::query()->create([
                        'user_id' => $owner?->getKey(),
                        'code' => $code,
                        'destination_url' => $destinationUrl,
                        'status' => ShortLink::STATUS_ACTIVE,
                        'expires_at' => $expiresAt?->setTimezone('UTC'),
                    ]);

                    $this->invalidateCacheAfterCommit($code);

                    return $shortLink;
                });
            } catch (QueryException $exception) {
                if (! $this->isCodeCollision($exception)) {
                    throw $exception;
                }

                if ($customCode !== null) {
                    throw ValidationException::withMessages([
                        'custom_code' => 'This custom code is already in use.',
                    ]);
                }

                if ($attempt === $attemptLimit) {
                    throw new ShortCodeAllocationException(
                        'Unable to allocate a unique short code after the configured attempts.',
                        previous: $exception,
                    );
                }
            }
        }

        throw new ShortCodeAllocationException('Unable to allocate a unique short code.');
    }

    /**
     * @return array{found: true, id: int, destination_url: string, status: string, expires_at: ?string}|null
     */
    public function resolve(string $code): ?array
    {
        $cacheKey = $this->cacheKey($code);
        $cached = null;

        try {
            $cached = Cache::store($this->cacheStore())->get($cacheKey);
        } catch (Throwable $exception) {
            $this->logCacheFailure('read', $code, $exception);
        }

        if (is_array($cached) && ($cached['found'] ?? null) === false) {
            return null;
        }

        if ($this->isFoundCachePayload($cached)) {
            return $cached;
        }

        $shortLink = ShortLink::query()
            ->select(['id', 'code', 'destination_url', 'status', 'expires_at'])
            ->where('code', $code)
            ->first();

        if ($shortLink === null) {
            $this->cachePayload($code, ['found' => false], max(1, (int) config('shortener.negative_cache_ttl', 15)));

            return null;
        }

        $payload = [
            'found' => true,
            'id' => (int) $shortLink->getKey(),
            'destination_url' => $shortLink->destination_url,
            'status' => $shortLink->status,
            'expires_at' => $shortLink->expires_at?->toIso8601String(),
        ];

        $this->cachePayload($code, $payload, $this->cacheTtlFor($shortLink));

        return $payload;
    }

    /** @param array<string, mixed> $attributes */
    public function update(ShortLink $link, User $owner, array $attributes): ShortLink
    {
        $this->authorizeOwner($link, $owner);

        $destinationUrl = (string) ($attributes['destination_url'] ?? $link->destination_url);
        $expiration = array_key_exists('expires_at', $attributes)
            ? $this->parseExpiration($attributes['expires_at'])
            : $link->expires_at;
        $destinationUrl = $this->validateDestination($destinationUrl, $expiration);

        return DB::transaction(function () use ($link, $destinationUrl, $expiration): ShortLink {
            $link->forceFill([
                'destination_url' => $destinationUrl,
                'expires_at' => $expiration?->setTimezone('UTC'),
            ])->save();

            $this->invalidateCacheAfterCommit($link->code);

            return $link->refresh();
        });
    }

    public function disable(ShortLink $link, User $owner): void
    {
        $this->authorizeOwner($link, $owner);

        DB::transaction(function () use ($link): void {
            $link->forceFill(['status' => ShortLink::STATUS_DISABLED])->save();
            $this->invalidateCacheAfterCommit($link->code);
        });
    }

    private function validateDestination(string $destinationUrl, ?CarbonImmutable $expiresAt): string
    {
        $destinationUrl = trim($destinationUrl);
        $parts = parse_url($destinationUrl);
        $scheme = is_array($parts) ? strtolower((string) ($parts['scheme'] ?? '')) : '';
        $host = is_array($parts) ? strtolower(trim((string) ($parts['host'] ?? ''), '[]')) : '';

        if (
            strlen($destinationUrl) > 2048
            || filter_var($destinationUrl, FILTER_VALIDATE_URL) === false
            || ! in_array($scheme, ['http', 'https'], true)
            || $host === ''
            || isset($parts['user'])
            || isset($parts['pass'])
        ) {
            throw ValidationException::withMessages([
                'destination_url' => 'Enter a valid HTTP or HTTPS URL without embedded credentials.',
            ]);
        }

        if (config('shortener.reject_private_destinations', true) && $this->isPrivateHost($host)) {
            throw ValidationException::withMessages([
                'destination_url' => 'Private and local destinations are not allowed.',
            ]);
        }

        if ($expiresAt !== null && $expiresAt->lessThanOrEqualTo(CarbonImmutable::now())) {
            throw ValidationException::withMessages([
                'expires_at' => 'The expiration date must be in the future.',
            ]);
        }

        return $destinationUrl;
    }

    private function isPrivateHost(string $host): bool
    {
        if (
            $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
            || str_ends_with($host, '.test')
        ) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        return filter_var(
            $host,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) === false;
    }

    private function parseExpiration(mixed $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonImmutable) {
            return $value;
        }

        try {
            return CarbonImmutable::parse((string) $value);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'expires_at' => 'Enter a valid expiration date.',
            ]);
        }
    }

    private function authorizeOwner(ShortLink $link, User $owner): void
    {
        if ((int) $link->user_id !== (int) $owner->getKey()) {
            throw new AuthorizationException;
        }
    }

    private function isCodeCollision(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        $message = strtolower($exception->getMessage());
        $isDuplicate = in_array($driverCode, [19, 1062], true) || $sqlState === '23505';

        return $isDuplicate
            && (str_contains($message, 'short_links_code_unique') || str_contains($message, 'short_links.code'));
    }

    private function cacheTtlFor(ShortLink $link): int
    {
        if ($link->status !== ShortLink::STATUS_ACTIVE) {
            return max(1, (int) config('shortener.disabled_cache_ttl', 60));
        }

        $ttl = max(1, (int) config('shortener.cache_ttl', 300));

        if ($link->expires_at !== null) {
            $remainingSeconds = $link->expires_at->getTimestamp() - time();

            return min($ttl, max(1, $remainingSeconds));
        }

        return $ttl;
    }

    /**
     * @phpstan-assert-if-true array{found: true, id: int, destination_url: string, status: string, expires_at: ?string} $payload
     */
    private function isFoundCachePayload(mixed $payload): bool
    {
        return is_array($payload)
            && ($payload['found'] ?? null) === true
            && is_int($payload['id'] ?? null)
            && is_string($payload['destination_url'] ?? null)
            && is_string($payload['status'] ?? null)
            && (($payload['expires_at'] ?? null) === null || is_string($payload['expires_at']));
    }

    /** @param array{found: false}|array{found: true, id: int, destination_url: string, status: string, expires_at: ?string} $payload */
    private function cachePayload(string $code, array $payload, int $ttl): void
    {
        try {
            Cache::store($this->cacheStore())->put($this->cacheKey($code), $payload, $ttl);
        } catch (Throwable $exception) {
            $this->logCacheFailure('write', $code, $exception);
        }
    }

    private function invalidateCacheAfterCommit(string $code): void
    {
        DB::afterCommit(function () use ($code): void {
            try {
                Cache::store($this->cacheStore())->forget($this->cacheKey($code));
            } catch (Throwable $exception) {
                $this->logCacheFailure('invalidate', $code, $exception);
            }
        });
    }

    private function cacheStore(): string
    {
        return (string) config('shortener.cache_store', 'redis');
    }

    private function cacheKey(string $code): string
    {
        return 'shortener:v1:resolve:'.$code;
    }

    private function logCacheFailure(string $operation, string $code, Throwable $exception): void
    {
        Log::warning('Short-link cache operation failed.', [
            'operation' => $operation,
            'code' => $code,
            'exception' => $exception::class,
        ]);
    }
}
