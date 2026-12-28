<?php

namespace App\Services;

use App\Enums\MonitorStatus;
use App\Jobs\RefreshCertificate;
use App\Models\Monitor;
use App\Models\Workspace;
use App\Services\Monitoring\IncidentManager;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MonitorService
{
    public function __construct(private InstanceSettings $settings, private IncidentManager $incidents) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(Workspace $workspace, array $attributes): Monitor
    {
        $monitor = DB::transaction(function () use ($workspace, $attributes): Monitor {
            // Lock the workspace so two requests at once can't both take the last place.
            Workspace::query()->whereKey($workspace->id)->lockForUpdate()->first();
            $limit = $this->settings->monitorLimit();

            if ($workspace->monitors()->count() >= $limit) {
                throw ValidationException::withMessages([
                    'url' => "You’ve reached the limit of {$limit} monitors in this workspace. Ask the admin of this server for more.",
                ]);
            }

            return $workspace->monitors()->create([
                'interval' => max($workspace->default_interval, $this->settings->minInterval()),
                'group_name' => config('uptimer.groups')[1],
                'channels' => $workspace->integrations()->pluck('type')->all(),
                ...$attributes,
            ]);
        });

        $this->refreshCertificate($monitor);

        return $monitor;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Monitor $monitor, array $attributes): Monitor
    {
        $monitor->fill($attributes);
        $urlChanged = $monitor->isDirty('url');

        if ($monitor->isDirty(['url', 'interval'])) {
            $monitor->next_check_at = 0;
        }

        if ($urlChanged) {
            $monitor->ssl_expires_at = null;
            $monitor->ssl_issuer = null;
            $monitor->ssl_warned_days = null;
        }

        $monitor->save();

        if ($urlChanged) {
            $this->refreshCertificate($monitor);
        }

        return $monitor;
    }

    /**
     * A pause with no end lasts until someone resumes the monitor.
     */
    public function setPaused(Monitor $monitor, bool $isPaused, ?CarbonInterface $until = null): Monitor
    {
        $pausedUntil = $isPaused ? $until?->utc() : null;

        if ($monitor->is_paused === $isPaused) {
            $monitor->forceFill(['paused_until' => $pausedUntil])->save();

            return $monitor;
        }

        DB::transaction(function () use ($monitor, $isPaused, $pausedUntil): void {
            if ($isPaused) {
                $this->incidents->closeForPause($monitor);
            }

            $monitor->forceFill([
                'is_paused' => $isPaused,
                'paused_until' => $pausedUntil,
                'status' => MonitorStatus::Pending,
                'failure_streak' => 0,
                'slow_streak' => 0,
                'streak_started_at' => null,
                'next_check_at' => 0,
            ])->save();
        });

        return $monitor;
    }

    /**
     * Resume every monitor whose pause has run out.
     */
    public function resumeDue(): void
    {
        Monitor::query()
            ->where('is_paused', true)
            ->where('paused_until', '<=', now())
            ->lazyById()
            ->each(fn (Monitor $monitor) => $this->setPaused($monitor, false));
    }

    private function refreshCertificate(Monitor $monitor): void
    {
        if ($monitor->usesTls()) {
            RefreshCertificate::dispatch($monitor);
        }
    }
}
