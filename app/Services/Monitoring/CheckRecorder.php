<?php

namespace App\Services\Monitoring;

use App\Enums\MonitorStatus;
use App\Models\CheckRollup;
use App\Models\Monitor;
use Illuminate\Support\Facades\DB;

/**
 * Turns one result into history, and works out what state the monitor is in.
 */
class CheckRecorder
{
    public function __construct(private IncidentManager $incidents) {}

    public function record(Monitor $monitor, CheckResult $result): void
    {
        DB::transaction(function () use ($monitor, $result): void {
            // The monitor may have been paused or deleted while the request was in flight.
            $current = Monitor::query()->whereKey($monitor->id)->lockForUpdate()->first(['id', 'is_paused']);

            if ($current === null || $current->is_paused) {
                return;
            }

            $now = now()->timestamp;
            $before = $monitor->status;
            $isSlow = $result->passed && $result->responseMs > $this->threshold($monitor);

            $this->updateStreaks($monitor, $result->passed, $isSlow, $now);
            $monitor->status = $this->nextStatus($monitor, $result->passed, $isSlow);
            $monitor->last_checked_at = $now;
            $monitor->last_response_ms = $result->passed ? $result->responseMs : null;

            if (! $result->passed && $monitor->status !== MonitorStatus::Down) {
                // Look again soon, so a slow interval doesn't delay the first alert.
                $monitor->next_check_at = min($monitor->next_check_at, $now + config('uptimer.rules.retry_seconds'));
            }

            $monitor->save();

            $monitor->checks()->create([
                'checked_at' => $now,
                'status' => ! $result->passed ? MonitorStatus::Down : ($isSlow ? MonitorStatus::Degraded : MonitorStatus::Up),
                'http_status' => $result->httpStatus,
                'response_ms' => $result->responseMs,
                'error' => $result->error,
            ]);

            $this->addToRollup($monitor, $result, $before, $now);
            $this->incidents->sync($monitor, $result);
        });
    }

    private function threshold(Monitor $monitor): int
    {
        return $monitor->threshold_ms ?? $monitor->workspace->degraded_threshold_ms;
    }

    private function updateStreaks(Monitor $monitor, bool $passed, bool $isSlow, int $now): void
    {
        $wasFailing = $monitor->failure_streak > 0;
        $wasSlow = $monitor->slow_streak > 0;

        $monitor->failure_streak = $passed ? 0 : $monitor->failure_streak + 1;
        $monitor->slow_streak = $isSlow ? $monitor->slow_streak + 1 : 0;

        if ($passed && ! $isSlow) {
            $monitor->streak_started_at = null;
        } elseif ((! $passed && ! $wasFailing) || ($isSlow && ! $wasSlow)) {
            $monitor->streak_started_at = $now;
        }
    }

    private function nextStatus(Monitor $monitor, bool $passed, bool $isSlow): MonitorStatus
    {
        if (! $passed) {
            return $monitor->failure_streak >= config('uptimer.rules.failures_before_down')
                ? MonitorStatus::Down
                : $monitor->status;
        }

        return $isSlow && ($monitor->slow_streak >= config('uptimer.rules.slow_before_degraded') || $monitor->status === MonitorStatus::Degraded)
            ? MonitorStatus::Degraded
            : MonitorStatus::Up;
    }

    /**
     * A blip that never becomes an outage doesn't count against uptime. Once an
     * outage is confirmed, the failures that led to it are counted as well.
     */
    private function addToRollup(Monitor $monitor, CheckResult $result, MonitorStatus $before, int $now): void
    {
        $rollup = $monitor->rollups()->firstOrNew(['slot' => CheckRollup::slotFor($now)]);
        $rollup->checks++;

        if ($monitor->status === MonitorStatus::Down) {
            $rollup->down += $before === MonitorStatus::Down ? 1 : $monitor->failure_streak;
            $rollup->down = min($rollup->down, $rollup->checks);
        } elseif ($monitor->status === MonitorStatus::Degraded && $result->passed) {
            $rollup->degraded += $before === MonitorStatus::Degraded ? 1 : $monitor->slow_streak;
            $rollup->degraded = min($rollup->degraded, $rollup->checks);
        }

        if ($result->passed) {
            $step = CheckRollup::histogramStep($result->responseMs);
            $histogram = $rollup->histogram;
            $histogram[$step] = ($histogram[$step] ?? 0) + 1;

            $rollup->histogram = $histogram;
            $rollup->responses++;
            $rollup->response_ms += $result->responseMs;
            $rollup->max_ms = max($rollup->max_ms, $result->responseMs);

            foreach ($result->timings ?? [] as $phase => $ms) {
                $rollup->{$phase.'_ms'} += $ms;
            }
        }

        $rollup->save();
    }
}
