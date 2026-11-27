<?php

namespace App\Models;

use Database\Factories\LinkDailyAnalyticsFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LinkDailyAnalytics extends Model
{
    /** @use HasFactory<LinkDailyAnalyticsFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'short_link_id',
        'date',
        'total_clicks',
        'mobile_clicks',
        'desktop_clicks',
        'tablet_clicks',
        'unknown_clicks',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total_clicks' => 'integer',
            'mobile_clicks' => 'integer',
            'desktop_clicks' => 'integer',
            'tablet_clicks' => 'integer',
            'unknown_clicks' => 'integer',
        ];
    }

    /** @return BelongsTo<ShortLink, $this> */
    public function shortLink(): BelongsTo
    {
        return $this->belongsTo(ShortLink::class);
    }
}
