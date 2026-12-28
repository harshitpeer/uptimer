<?php

namespace App\Services\Monitoring;

use App\Jobs\StreamDatadogMetrics;
use App\Models\Monitor;
use App\Services\InstanceSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

class CheckRunner
{
    private const HEARTBEAT_KEY = 'uptimer:last_run';

    private const SECONDS_BETWEEN_MANUAL_CHECKS = 10;

    public function __construct(
        private HttpProber $prober,
        private CheckRecorder $recorder,
        private InstanceSettings $settings,
    ) {}

    /**
     * Check every monitor whose turn it is. Safe to run in several processes
     * at once, because each monitor is claimed before it is checked.
     */
    public function runDue(): int
    {
        Cache::forever(self::HEARTBEAT_KEY, now()->timestamp);

        $checked = 0;

        do {
            $due = Monitor::query()
                ->with('workspace.users', 'workspace.integrations')
                ->where('is_paused', false)
                ->where('next_check_at', '<=', now()->timestamp + 1)
                ->orderBy('next_check_at')
                ->limit(100)
                ->get();

            $claimed = $due->filter(fn (Monitor $monitor): bool => $this->claim($monitor));
            $this->check($claimed);
            $checked += $claimed->count();
        } while ($due->count() === 100);

        return $checked;
    }

    /**
     * Check one monitor right away. Null if it was checked moments ago, so that
     * repeated clicks can't turn a short blip into an outage.
     */
    public function checkNow(Monitor $monitor): ?CheckResult
    {
        if ($monitor->last_checked_at > now()->timestamp - self::SECONDS_BETWEEN_MANUAL_CHECKS || ! $this->claim($monitor)) {
            return null;
        }

        return $this->check($monitor->newCollection([$monitor->loadMissing('workspace.users', 'workspace.integrations')]))[$monitor->id];
    }

    /**
     * When the scheduler last asked for checks. Null if it never has.
     */
    public static function lastRunAt(): ?int
    {
        return Cache::get(self::HEARTBEAT_KEY);
    }

    /**
     * Whether cron has been doing its work lately.
     */
    public static function isScheduled(): bool
    {
        return self::lastRunAt() > now()->timestamp - 600;
    }

    private function claim(Monitor $monitor): bool
    {
        $next = now()->timestamp + max($monitor->interval, $this->settings->minInterval());

        $claimed = Monitor::query()
            ->whereKey($monitor->id)
            ->where('next_check_at', $monitor->next_check_at)
            ->where('is_paused', false)
            ->update(['next_check_at' => $next]);

        $monitor->next_check_at = $next;
        $monitor->syncOriginalAttribute('next_check_at');

        return $claimed === 1;
    }

    /**
     * @param  Collection<int, Monitor>  $monitors
     * @return array<int, CheckResult>
     */
    private function check(Collection $monitors): array
    {
        if ($monitors->isEmpty()) {
            return [];
        }

        $results = $this->prober->probe($monitors);

        foreach ($monitors as $monitor) {
            try {
                $this->recorder->record($monitor, $results[$monitor->id]);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        $this->streamMetrics($monitors, $results);

        return $results;
    }

    /**
     * @param  Collection<int, Monitor>  $monitors
     * @param  array<int, CheckResult>  $results
     */
    private function streamMetrics(Collection $monitors, array $results): void
    {
        foreach ($monitors->groupBy('workspace_id') as $group) {
            $datadog = $group->first()->workspace->integrations->firstWhere('type', 'datadog');

            if ($datadog === null) {
                continue;
            }

            StreamDatadogMetrics::dispatch($datadog, now()->timestamp, $group->map(fn (Monitor $monitor): array => [
                'monitor' => $monitor->name,
                'host' => $monitor->host(),
                'up' => $results[$monitor->id]->passed,
                'ms' => $results[$monitor->id]->responseMs,
            ])->values()->all());
        }
    }
}
