<?php

namespace App\Jobs;

use App\Enums\AlertType;
use App\Enums\Impact;
use App\Models\Incident;
use App\Services\Alerts\AlertDispatcher;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Keeps reminding people about an outage until someone acknowledges it.
 */
class EscalateIncidents
{
    use Dispatchable;

    public function handle(AlertDispatcher $alerts): void
    {
        Incident::query()
            ->with('monitor.workspace.integrations')
            ->where('impact', Impact::Down)
            ->whereNull(['acknowledged_at', 'recovered_at', 'resolved_at'])
            ->lazyById()
            ->each(function (Incident $incident) use ($alerts): void {
                $minutes = $incident->alerted_at->diffInMinutes(now());
                $workspace = $incident->monitor->workspace;

                if ($incident->realerted_at === null && $minutes >= $workspace->realert_after_minutes) {
                    $incident->update(['realerted_at' => now()]);
                    $alerts->forIncident(AlertType::Reminder, $incident);
                }

                foreach ($workspace->escalationSteps() as $index => $step) {
                    if ($incident->escalation_level <= $index && $minutes >= $step['after']) {
                        $incident->update(['escalation_level' => $index + 1]);
                        $alerts->forIncident(AlertType::Escalation, $incident, $step['channels']);
                    }
                }
            });
    }
}
