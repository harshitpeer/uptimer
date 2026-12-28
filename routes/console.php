<?php

use App\Jobs\EscalateIncidents;
use App\Jobs\PruneHistory;
use App\Jobs\RefreshCertificate;
use App\Jobs\SendWeeklyDigests;
use App\Models\Monitor;
use App\Services\Monitoring\CheckRunner;
use App\Services\MonitorService;
use App\Services\Updates\ReleaseFeed;
use App\Services\Updates\Updater;
use App\Services\Updates\UpdateRequest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
| Everything runs inside the one "schedule:run" that cron starts each minute.
| These are closures on purpose: scheduled commands need proc_open(), which
| many shared hosts turn off.
*/

Schedule::call(fn () => app(Updater::class)->finishIfPending())->everyMinute()->evenInMaintenanceMode()->name('finish-update');
Schedule::call(fn () => app(ReleaseFeed::class)->refreshIfStale())->hourly()->name('look-for-updates');
Schedule::call(fn () => EscalateIncidents::dispatchSync())->everyMinute()->name('escalate-incidents');
Schedule::call(fn () => SendWeeklyDigests::dispatchSync())->hourly()->name('weekly-digests');
Schedule::call(fn () => PruneHistory::dispatchSync())->dailyAt('03:10')->name('prune-history');

Schedule::call(function (): void {
    Monitor::query()
        ->where('is_paused', false)
        ->lazyById()
        ->filter(fn (Monitor $monitor): bool => $monitor->usesTls())
        ->each(fn (Monitor $monitor) => RefreshCertificate::dispatch($monitor));
})->dailyAt('04:20')->name('refresh-certificates');

Schedule::call(fn () => app(MonitorService::class)->resumeDue())->everyMinute()->name('resume-monitors');
Schedule::call(fn () => app(CheckRunner::class)->runDue())->everyTenSeconds()->name('run-checks');

Schedule::call(fn () => Artisan::call('queue:work', [
    '--stop-when-empty' => true,
    '--max-time' => 30,
    '--sleep' => 0,
    '--timeout' => 60,
]))->everyTenSeconds()->name('work-queue');

// Stays last: once the files are replaced, nothing else may run in this process.
Schedule::call(function (): void {
    if (app(UpdateRequest::class)->run()) {
        exit;
    }
})->everyMinute()->name('requested-update');
