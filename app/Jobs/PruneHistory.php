<?php

namespace App\Jobs;

use App\Models\Check;
use App\Models\CheckRollup;
use App\Models\Incident;
use App\Models\Subscriber;
use App\Services\InstanceSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;

class PruneHistory
{
    use Dispatchable;

    public function handle(InstanceSettings $settings): void
    {
        $oldest = now()->subDays($settings->historyDays());

        $this->deleteInChunks(Check::query()->where('checked_at', '<', now()->subDays(config('uptimer.checks.keep_raw_days'))->timestamp));
        $this->deleteInChunks(CheckRollup::query()->where('slot', '<', $oldest->timestamp));
        $this->deleteInChunks(Incident::query()->where('resolved_at', '<', $oldest));
        $this->deleteInChunks(Subscriber::query()->whereNull('confirmed_at')->where('created_at', '<', now()->subWeek()));
    }

    /**
     * Small batches keep locks short, so checks can carry on meanwhile.
     */
    private function deleteInChunks(Builder $query): void
    {
        do {
            $ids = (clone $query)->limit(1000)->pluck('id');
            $query->getModel()->newQuery()->whereKey($ids)->delete();
        } while ($ids->count() === 1000);
    }
}
