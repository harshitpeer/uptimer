<?php

use App\Enums\AlertType;
use App\Enums\Impact;
use App\Enums\MonitorStatus;
use App\Jobs\EscalateIncidents;
use App\Jobs\PruneHistory;
use App\Jobs\SendAlert;
use App\Models\CheckRollup;
use App\Models\Integration;
use App\Models\Monitor;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Monitoring\CheckResult;
use App\Services\Monitoring\CheckRunner;
use App\Services\Monitoring\IncidentManager;
use App\Services\MonitorService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();
    $this->travelTo('2026-06-10 12:00:00');
    $this->workspace = Workspace::factory()->has(User::factory()->admin())->create();
    $this->monitor = Monitor::factory()->up()->for($this->workspace)->create(['name' => 'Shop']);
    Integration::factory()->for($this->workspace)->create();
});

function alertsSent(): array
{
    return Queue::pushed(SendAlert::class)->map(fn (SendAlert $job) => $job->alert->type)->all();
}

it('checks only the monitors that are due', function () {
    Http::fake(['*' => Http::response('ok')]);
    $this->monitor->forceFill(['next_check_at' => 0])->save();
    $later = Monitor::factory()->for($this->workspace)->create();
    $later->forceFill(['next_check_at' => now()->timestamp + 600])->save();
    $paused = Monitor::factory()->for($this->workspace)->create();
    $paused->forceFill(['next_check_at' => 0, 'is_paused' => true])->save();

    expect(app(CheckRunner::class)->runDue())->toBe(1)
        ->and(app(CheckRunner::class)->runDue())->toBe(0)
        ->and($this->monitor->checks()->count())->toBe(1)
        ->and($this->monitor->refresh()->next_check_at)->toBe(now()->timestamp + $this->monitor->interval)
        ->and(CheckRunner::lastRunAt())->toBe(now()->timestamp);
});

it('resumes a monitor when its pause runs out', function () {
    $service = app(MonitorService::class);
    $service->setPaused($this->monitor, true, now()->addHour());
    $indefinite = Monitor::factory()->for($this->workspace)->create();
    $service->setPaused($indefinite, true);

    $this->travel(59)->minutes();
    $service->resumeDue();
    expect($this->monitor->refresh()->is_paused)->toBeTrue();

    $this->travel(1)->minutes();
    $service->resumeDue();
    expect($this->monitor->refresh())->is_paused->toBeFalse()->paused_until->toBeNull()
        ->and($indefinite->refresh()->is_paused)->toBeTrue();
});

it('reads failures from the response', function (Closure $response, string $error) {
    Http::fake(['*' => $response]);
    $this->monitor->forceFill(['next_check_at' => 0])->save();

    app(CheckRunner::class)->runDue();

    expect($this->monitor->checks()->sole())->error->toBe($error)->status->toBe(MonitorStatus::Down);
})->with([
    'server error' => [fn () => Http::response('', 503), 'HTTP 503 response'],
    'missing page' => [fn () => Http::response('', 404), 'HTTP 404 response'],
    'timeout' => [fn () => throw new ConnectionException('cURL error 28: Operation timed out'), 'Timed out'],
]);

it('goes down only after three failures in a row', function () {
    recordChecks($this->monitor, CheckResult::failed('HTTP 500 response', 500), 2);
    expect($this->monitor->status)->toBe(MonitorStatus::Up)->and($this->monitor->incidents()->count())->toBe(0);

    recordChecks($this->monitor, CheckResult::failed('HTTP 500 response', 500), 3);

    $incident = $this->monitor->incidents()->sole();
    expect($this->monitor->status)->toBe(MonitorStatus::Down)
        ->and($incident->impact)->toBe(Impact::Down)
        ->and($incident->started_at->toTimeString())->toBe('12:01:00')
        ->and(alertsSent())->toBe([AlertType::Down]);
});

it('ignores a single failure in the uptime figure but counts a confirmed outage in full', function () {
    recordChecks($this->monitor, CheckResult::failed('Timed out'));
    recordChecks($this->monitor, CheckResult::passed(100));
    expect($this->monitor->rollups()->sum('down'))->toEqual(0);

    recordChecks($this->monitor, CheckResult::failed('Timed out'), 4);
    expect($this->monitor->rollups()->sum('down'))->toEqual(4);
});

it('opens a degraded incident after two slow checks', function () {
    recordChecks($this->monitor, CheckResult::passed(5000));
    expect($this->monitor->status)->toBe(MonitorStatus::Up);

    recordChecks($this->monitor, CheckResult::passed(5000));
    expect($this->monitor->status)->toBe(MonitorStatus::Degraded)
        ->and($this->monitor->incidents()->sole()->impact)->toBe(Impact::Degraded);
});

it('treats responses over three seconds as slow unless the monitor has its own limit', function () {
    recordChecks($this->monitor, CheckResult::passed(3000), 2);
    expect($this->monitor->status)->toBe(MonitorStatus::Up);

    recordChecks($this->monitor, CheckResult::passed(3001), 2);
    expect($this->monitor->status)->toBe(MonitorStatus::Degraded);

    $strict = Monitor::factory()->up()->for($this->workspace)->create(['threshold_ms' => 500]);
    recordChecks($strict, CheckResult::passed(501), 2);
    expect($strict->status)->toBe(MonitorStatus::Degraded);
});

it('announces recovery at once and resolves ten minutes later', function () {
    recordChecks($this->monitor, CheckResult::failed('Timed out'), 3);
    recordChecks($this->monitor, CheckResult::passed(100));

    $incident = $this->monitor->incidents()->sole();
    expect($incident->recovered_at)->not->toBeNull()->and($incident->resolved_at)->toBeNull()
        ->and(alertsSent())->toBe([AlertType::Down, AlertType::Recovered]);

    recordChecks($this->monitor, CheckResult::passed(100), 10);
    expect($incident->refresh()->resolved_at)->not->toBeNull()
        ->and($this->monitor->incidents()->count())->toBe(1);
});

it('reopens the same incident when a service fails again before it is resolved', function () {
    recordChecks($this->monitor, CheckResult::failed('Timed out'), 3);
    recordChecks($this->monitor, CheckResult::passed(100));
    recordChecks($this->monitor, CheckResult::failed('Timed out'), 3);

    expect($this->monitor->incidents()->sole()->recovered_at)->toBeNull()
        ->and(alertsSent())->toBe([AlertType::Down, AlertType::Recovered, AlertType::Down]);
});

it('reminds and escalates until someone acknowledges', function () {
    Integration::factory()->for($this->workspace)->create(['type' => 'webhook', 'config' => ['webhook_url' => 'https://example.com']]);
    $this->workspace->update(['realert_after_minutes' => 2, 'escalation_policy' => [['after' => 5, 'channels' => ['webhook']]]]);
    recordChecks($this->monitor, CheckResult::failed('Timed out'), 3);

    $this->travel(2)->minutes();
    EscalateIncidents::dispatchSync();
    EscalateIncidents::dispatchSync();
    expect(alertsSent())->toBe([AlertType::Down, AlertType::Reminder]);

    $this->travel(3)->minutes();
    EscalateIncidents::dispatchSync();
    EscalateIncidents::dispatchSync();
    expect(alertsSent())->toBe([AlertType::Down, AlertType::Reminder, AlertType::Escalation]);
});

it('stays quiet once an incident is acknowledged', function () {
    recordChecks($this->monitor, CheckResult::failed('Timed out'), 3);
    app(IncidentManager::class)->acknowledge($this->monitor->incidents()->sole(), $this->workspace->users->first());

    $this->travel(1)->hours();
    EscalateIncidents::dispatchSync();

    expect(alertsSent())->toBe([AlertType::Down]);
});

it('does not alert through channels switched off in settings', function () {
    $this->workspace->update(['notify_email' => false]);
    $this->monitor->unsetRelation('workspace');

    recordChecks($this->monitor, CheckResult::failed('Timed out'), 3);

    expect(alertsSent())->toBe([]);
});

it('removes history past its limit and keeps the rest', function () {
    foreach ([200, 10] as $days) {
        $this->monitor->rollups()->create(['slot' => CheckRollup::slotFor(now()->subDays($days)->timestamp), 'checks' => 1, 'histogram' => []]);
        $this->monitor->checks()->create(['checked_at' => now()->subDays($days)->timestamp, 'status' => MonitorStatus::Up]);
    }
    $this->monitor->checks()->create(['checked_at' => now()->timestamp, 'status' => MonitorStatus::Up]);

    PruneHistory::dispatchSync();

    expect($this->monitor->rollups()->count())->toBe(1)->and($this->monitor->checks()->count())->toBe(1);
});
