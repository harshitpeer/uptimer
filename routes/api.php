<?php

use App\Http\Controllers\Api\IncidentController;
use App\Http\Controllers\Api\MonitorController;
use App\Http\Middleware\UseWorkspace;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['auth:api', 'throttle:api', UseWorkspace::class])->name('api.')->group(function (): void {
    Route::get('monitors', [MonitorController::class, 'index'])->name('monitors.index');
    Route::post('monitors', [MonitorController::class, 'store'])->name('monitors.store');
    Route::get('incidents', [IncidentController::class, 'index'])->name('incidents.index');

    Route::middleware('can:access,monitor')->group(function (): void {
        Route::get('monitors/{monitor}', [MonitorController::class, 'show'])->name('monitors.show');
        Route::patch('monitors/{monitor}', [MonitorController::class, 'update'])->name('monitors.update');
        Route::delete('monitors/{monitor}', [MonitorController::class, 'destroy'])->name('monitors.destroy');
        Route::post('monitors/{monitor}/pause', [MonitorController::class, 'pause'])->name('monitors.pause');
        Route::post('monitors/{monitor}/resume', [MonitorController::class, 'resume'])->name('monitors.resume');
        Route::get('monitors/{monitor}/checks', [MonitorController::class, 'checks'])->name('monitors.checks');
        Route::get('monitors/{monitor}/metrics', [MonitorController::class, 'metrics'])->name('monitors.metrics');
    });
});
