<?php

namespace App\Services\Monitoring;

use App\Enums\AlertType;
use App\Enums\Impact;
use App\Enums\MonitorStatus;
use App\Enums\UpdateStatus;
use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\Monitor;
use App\Models\User;
use App\Services\Alerts\AlertDispatcher;
use Illuminate\Support\Carbon;

/**
 * Opens, escalates and closes incidents as a monitor changes state.
 */
class IncidentManager
{
    public function __construct(private AlertDispatcher $alerts) {}

    public function sync(Monitor $monitor, CheckResult $result): void
    {
        $incident = $monitor->openIncident()->first();
        $incident?->setRelation('monitor', $monitor);

        if ($monitor->status === MonitorStatus::Down) {
            $this->handleDown($monitor, $incident, $result);
        } elseif ($result->passed) {
            $this->handlePassing($monitor, $incident, $result);
        }
    }

    public function acknowledge(Incident $incident, User $user): void
    {
        if ($incident->acknowledged_at !== null || $incident->resolved_at !== null) {
            return;
        }

        $incident->update(['acknowledged_at' => now(), 'acknowledged_by' => $user->id]);
        $this->addUpdate($incident, UpdateStatus::Identified, 'We have seen this and are looking into it.', $user);
    }

    public function postUpdate(Incident $incident, UpdateStatus $status, string $body, ?User $user = null): IncidentUpdate
    {
        $update = $this->addUpdate($incident, $status, $body, $user);

        if ($status === UpdateStatus::Resolved && $incident->resolved_at === null) {
            $incident->update(['resolved_at' => now(), 'recovered_at' => $incident->recovered_at ?? now()]);
        }

        return $update;
    }

    /**
     * Pausing means nobody is measuring any more, so nothing can stay open.
     */
    public function closeForPause(Monitor $monitor): void
    {
        $incident = $monitor->openIncident()->first();

        if ($incident !== null) {
            $this->postUpdate($incident, UpdateStatus::Resolved, 'Monitoring was paused, so this incident was closed.');
        }
    }

    private function handleDown(Monitor $monitor, ?Incident $incident, CheckResult $result): void
    {
        $cause = $result->error ?? 'No response';

        if ($incident === null) {
            $this->open($monitor, Impact::Down, "{$monitor->name} is unavailable", $cause,
                'Checks are failing and the service is not responding normally.',
                "Checks are failing: {$cause}. We are investigating.");

            return;
        }

        if ($incident->impact === Impact::Degraded) {
            $incident->update([
                'impact' => Impact::Down, 'title' => "{$monitor->name} is unavailable", 'cause' => $cause,
                'summary' => 'Slow responses have turned into failed checks.',
                ...$this->freshAlertClock(),
            ]);
            $this->addUpdate($incident, UpdateStatus::Investigating, "Slow responses have become an outage: {$cause}.");
            $this->alerts->forIncident(AlertType::Down, $incident);

            return;
        }

        if ($incident->recovered_at !== null) {
            $incident->update(['cause' => $cause, ...$this->freshAlertClock()]);
            $this->addUpdate($incident, UpdateStatus::Investigating, "Checks are failing again: {$cause}.");
            $this->alerts->forIncident(AlertType::Down, $incident);
        }
    }

    private function handlePassing(Monitor $monitor, ?Incident $incident, CheckResult $result): void
    {
        $isDegraded = $monitor->status === MonitorStatus::Degraded;

        if ($incident === null) {
            if ($isDegraded) {
                $this->open($monitor, Impact::Degraded, "{$monitor->name} is responding slowly", 'Slow responses',
                    'Checks are passing, but responses are slower than normal.',
                    "The last check took {$result->responseMs} ms. We are investigating.");
            }

            return;
        }

        if ($isDegraded && $incident->impact === Impact::Degraded) {
            if ($incident->recovered_at !== null) {
                $incident->update(['recovered_at' => null]);
                $this->addUpdate($incident, UpdateStatus::Investigating, 'Responses are slow again.');
            }

            return;
        }

        if ($incident->recovered_at === null) {
            $incident->update(['recovered_at' => now()]);
            $this->addUpdate($incident, UpdateStatus::Monitoring, $isDegraded
                ? 'The service is responding again, but slower than normal. We are watching it.'
                : 'Checks are passing again. We are watching to make sure it stays that way.');
            $this->alerts->forIncident(AlertType::Recovered, $incident);

            return;
        }

        $minutes = config('uptimer.rules.resolve_after_minutes');

        if (! $isDegraded && $incident->recovered_at->lte(now()->subMinutes($minutes))) {
            $incident->update(['resolved_at' => now()]);
            $this->addUpdate($incident, UpdateStatus::Resolved, "Checks have passed for {$minutes} minutes. This incident is resolved.");
        }
    }

    private function open(Monitor $monitor, Impact $impact, string $title, string $cause, string $summary, string $firstUpdate): void
    {
        $incident = $monitor->incidents()->create([
            'title' => $title,
            'impact' => $impact,
            'cause' => $cause,
            'summary' => $summary,
            'started_at' => Carbon::createFromTimestamp($monitor->streak_started_at ?? now()->timestamp),
            'alerted_at' => now(),
        ]);
        $incident->setRelation('monitor', $monitor);

        $this->addUpdate($incident, UpdateStatus::Investigating, $firstUpdate);
        $this->alerts->forIncident($impact === Impact::Down ? AlertType::Down : AlertType::Degraded, $incident);
    }

    /**
     * @return array<string, mixed>
     */
    private function freshAlertClock(): array
    {
        return [
            'alerted_at' => now(), 'realerted_at' => null, 'escalation_level' => 0,
            'acknowledged_at' => null, 'acknowledged_by' => null, 'recovered_at' => null,
        ];
    }

    private function addUpdate(Incident $incident, UpdateStatus $status, string $body, ?User $user = null): IncidentUpdate
    {
        $update = $incident->updates()->create(['status' => $status, 'body' => $body, 'user_id' => $user?->id]);

        $this->alerts->forSubscribers($incident, $update);

        return $update;
    }
}
