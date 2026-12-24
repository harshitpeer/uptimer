<?php

namespace App\Services\Alerts;

use App\Enums\AlertType;
use App\Jobs\NotifySubscribers;
use App\Jobs\SendAlert;
use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\Integration;
use App\Models\Monitor;
use App\Models\Workspace;

/**
 * Decides who hears about what, then hands delivery to the queue.
 */
class AlertDispatcher
{
    /**
     * @param  list<string>|null  $channels  defaults to the monitor's own channels
     */
    public function forIncident(AlertType $type, Incident $incident, ?array $channels = null): void
    {
        $monitor = $incident->monitor;
        $minutes = max(1, (int) $incident->started_at->diffInMinutes(now()));

        [$title, $body] = match ($type) {
            AlertType::Down => ["{$monitor->name} is down", "{$incident->cause} at {$monitor->url}."],
            AlertType::Degraded => ["{$monitor->name} is degraded", "Responses are slower than normal. The last check took {$monitor->last_response_ms} ms."],
            AlertType::Reminder => ["{$monitor->name} is still down", "Down for {$minutes} min and nobody has acknowledged it. {$incident->cause} at {$monitor->url}."],
            AlertType::Escalation => ["Escalation: {$monitor->name} is down", "Down for {$minutes} min without an acknowledgement. {$incident->cause} at {$monitor->url}."],
            default => ["{$monitor->name} has recovered", "Checks are passing again after {$minutes} min."],
        };

        $this->dispatch($monitor, new AlertMessage(
            type: $type,
            title: $title,
            body: $body,
            workspace: $monitor->workspace->name,
            url: route('monitors.show', $monitor).'#incidents',
            occurredAt: now()->timestamp,
            monitorId: $monitor->public_id,
            monitorName: $monitor->name,
            monitorUrl: $monitor->url,
            incidentId: $incident->public_id,
            cause: $incident->cause,
        ), $channels);
    }

    public function certificateExpiring(Monitor $monitor, int $daysLeft): void
    {
        $when = match (true) {
            $daysLeft < 0 => 'has expired',
            $daysLeft === 0 => 'expires today',
            $daysLeft === 1 => 'expires tomorrow',
            default => "expires in {$daysLeft} days",
        };

        $this->dispatch($monitor, new AlertMessage(
            type: AlertType::CertificateExpiring,
            title: "The certificate for {$monitor->host()} {$when}",
            body: 'Renew it before '.$monitor->ssl_expires_at->format('F j, Y').' to avoid browser warnings.',
            workspace: $monitor->workspace->name,
            url: route('monitors.show', $monitor),
            occurredAt: now()->timestamp,
            monitorId: $monitor->public_id,
            monitorName: $monitor->name,
            monitorUrl: $monitor->url,
        ));
    }

    public function testMessage(Workspace $workspace): AlertMessage
    {
        return new AlertMessage(
            type: AlertType::Test,
            title: 'Test alert from Uptimer',
            body: 'If you can read this, alerts are set up correctly.',
            workspace: $workspace->name,
            url: route('integrations'),
            occurredAt: now()->timestamp,
        );
    }

    public function forSubscribers(Incident $incident, IncidentUpdate $update): void
    {
        $monitor = $incident->monitor;

        if ($monitor->is_public && $monitor->workspace->status_page_enabled) {
            NotifySubscribers::dispatch($update);
        }
    }

    /**
     * @param  list<string>|null  $channels
     */
    private function dispatch(Monitor $monitor, AlertMessage $alert, ?array $channels = null): void
    {
        $workspace = $monitor->workspace;
        $muted = array_keys(array_filter([
            'email' => ! $workspace->notify_email,
            'slack' => ! $workspace->notify_slack,
            'sms' => ! $workspace->notify_sms,
        ]));

        $workspace->integrations
            ->whereIn('type', $channels ?? $monitor->channels)
            ->whereNotIn('type', $muted)
            ->filter(fn (Integration $integration): bool => IntegrationCatalog::channel($integration->type)->accepts($alert))
            ->each(fn (Integration $integration) => SendAlert::dispatch($integration, $alert));
    }
}
