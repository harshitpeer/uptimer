<?php

namespace App\Jobs;

use App\Enums\Range;
use App\Mail\WeeklyDigestMail;
use App\Models\Workspace;
use App\Services\Monitoring\Metrics;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Mail;

/**
 * Runs hourly and mails each workspace once, on Monday morning where they are.
 */
class SendWeeklyDigests
{
    use Dispatchable;

    public function handle(Metrics $metrics): void
    {
        Workspace::query()
            ->with('users', 'monitors')
            ->where('weekly_digest', true)
            ->whereHas('monitors')
            ->lazyById()
            ->each(function (Workspace $workspace) use ($metrics): void {
                $local = now($workspace->timezone);

                if (! $local->isMonday() || $local->hour < 8 || $workspace->digest_sent_at?->gt(now()->subDays(6))) {
                    return;
                }

                $workspace->forceFill(['digest_sent_at' => now()])->save();
                $summary = $metrics->forMonitors($workspace->monitors, Range::Week)['monitors'];

                $rows = $workspace->monitors->map(fn ($monitor): array => [
                    'name' => $monitor->name,
                    'uptime' => $summary[$monitor->public_id]['uptime'],
                    'avgMs' => $summary[$monitor->public_id]['avgMs'],
                ])->all();

                $incidents = $workspace->incidents()->where('started_at', '>=', now()->subWeek())->count();

                foreach ($workspace->users as $user) {
                    Mail::to($user)->queue(new WeeklyDigestMail($workspace->name, $rows, $incidents));
                }
            });
    }
}
