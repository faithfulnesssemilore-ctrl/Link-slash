<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ShortLinkFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $code
 * @property string $destination_url
 * @property string $status
 * @property CarbonImmutable|null $expires_at
 */
class ShortLink extends Model
{
    /** @use HasFactory<ShortLinkFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_DISABLED = 'disabled';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'code',
        'destination_url',
        'status',
        'expires_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'expires_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<ClickEvent, $this> */
    public function clickEvents(): HasMany
    {
        return $this->hasMany(ClickEvent::class);
    }

    /** @return HasMany<LinkDailyAnalytics, $this> */
    public function dailyAnalytics(): HasMany
    {
        return $this->hasMany(LinkDailyAnalytics::class);
    }

    public function isExpired(?CarbonImmutable $at = null): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->lessThanOrEqualTo($at ?? CarbonImmutable::now());
    }

    /**
     * @param  Builder<ShortLink>  $query
     * @return Builder<ShortLink>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }
}
