<?php

namespace App\Console\Commands;

use App\Models\ClickEvent;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

#[Signature('shortener:prune-click-events')]
#[Description('Delete raw click events older than the configured retention period.')]
class PruneClickEvents extends Command
{
    public function handle(): int
    {
        $retentionDays = max(1, (int) config('shortener.click_retention_days', 30));
        $cutoff = CarbonImmutable::now('UTC')->subDays($retentionDays);
        $deleted = 0;

        ClickEvent::query()
            ->where('occurred_at', '<', $cutoff)
            ->chunkById(1000, function (Collection $events) use (&$deleted): void {
                $deleted += ClickEvent::query()->whereKey($events->modelKeys())->delete();
            });

        $this->info("Deleted {$deleted} click events older than {$retentionDays} days.");

        return self::SUCCESS;
    }
}
