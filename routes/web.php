<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\MonitorController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StatusPageController;
use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\UpdateController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\EnsureEmailIsConfirmed;
use App\Http\Middleware\UseWorkspace;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('status/{workspace:slug}', [StatusPageController::class, 'show'])->name('status.show');
Route::post('status/{workspace:slug}/subscribe', [SubscriberController::class, 'store'])->middleware('throttle:sensitive')->name('subscribers.store');
Route::get('subscriptions/{subscriber:token}/confirm', [SubscriberController::class, 'confirm'])->name('subscribers.confirm');
Route::get('subscriptions/{subscriber:token}/unsubscribe', [SubscriberController::class, 'leave'])->name('subscribers.unsubscribe');
Route::post('subscriptions/{subscriber:token}/unsubscribe', [SubscriberController::class, 'destroy']);

Route::middleware('guest')->group(function (): void {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::get('login/google', [GoogleLoginController::class, 'redirect'])->name('login.google');
    Route::get('login/google/callback', [GoogleLoginController::class, 'callback'])->middleware('throttle:sensitive')->name('login.google.callback');
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:sensitive');
    Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:sensitive')->name('password.email');
    Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [ResetPasswordController::class, 'store'])->middleware('throttle:sensitive')->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('verify-email', [EmailVerificationController::class, 'show'])->name('verification.notice');
    Route::put('verify-email', [EmailVerificationController::class, 'update'])->middleware('throttle:sensitive')->name('verification.update');
    Route::post('verify-email', [EmailVerificationController::class, 'send'])->middleware('throttle:sensitive')->name('verification.send');
    Route::get('verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware('throttle:sensitive')->name('verification.verify');
});

Route::middleware(['auth', EnsureEmailIsConfirmed::class])->group(function (): void {

    Route::get('dashboard', [DashboardController::class, 'show'])->name('dashboard');
    Route::get('monitors/{monitor}', [MonitorController::class, 'show'])->middleware('can:access,monitor')->name('monitors.show');
    Route::get('incidents', [IncidentController::class, 'index'])->name('incidents');
    Route::get('integrations', [IntegrationController::class, 'index'])->name('integrations');
    Route::get('settings', [SettingsController::class, 'show'])->name('settings');

    // What the pages above call from the browser. These answer with JSON.
    Route::prefix('app')->middleware(UseWorkspace::class)->name('app.')->group(function (): void {
        Route::get('overview', [DashboardController::class, 'data'])->name('overview');
        Route::get('shell', [DashboardController::class, 'shell'])->name('shell');

        Route::post('workspaces', [WorkspaceController::class, 'store'])->name('workspaces.store');
        Route::middleware('can:access,workspace')->group(function (): void {
            Route::put('workspaces/{workspace}/open', [WorkspaceController::class, 'open'])->name('workspaces.open');
            Route::delete('workspaces/{workspace}', [WorkspaceController::class, 'destroy'])->name('workspaces.destroy');
        });

        Route::post('monitors', [MonitorController::class, 'store'])->name('monitors.store');
        Route::middleware('can:access,monitor')->group(function (): void {
            Route::get('monitors/{monitor}', [MonitorController::class, 'data'])->name('monitors.data');
            Route::patch('monitors/{monitor}', [MonitorController::class, 'update'])->name('monitors.update');
            Route::put('monitors/{monitor}/paused', [MonitorController::class, 'pause'])->name('monitors.pause');
            Route::post('monitors/{monitor}/check', [MonitorController::class, 'check'])->name('monitors.check');
            Route::delete('monitors/{monitor}', [MonitorController::class, 'destroy'])->name('monitors.destroy');
        });

        Route::middleware('can:access,incident')->group(function (): void {
            Route::post('incidents/{incident}/acknowledge', [IncidentController::class, 'acknowledge'])->name('incidents.acknowledge');
            Route::post('incidents/{incident}/updates', [IncidentController::class, 'storeUpdate'])->name('incidents.updates');
        });

        Route::put('integrations/{type}', [IntegrationController::class, 'update'])->name('integrations.update');
        Route::delete('integrations/{type}', [IntegrationController::class, 'destroy'])->name('integrations.destroy');
        Route::post('integrations/{type}/test', [IntegrationController::class, 'test'])->middleware('throttle:sensitive')->name('integrations.test');
        Route::put('escalation-policy', [IntegrationController::class, 'updatePolicy'])->name('policy.update');

        Route::put('settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
        Route::put('settings/password', [SettingsController::class, 'updatePassword'])->middleware('throttle:sensitive')->name('settings.password');
        Route::put('settings/workspace', [SettingsController::class, 'updateWorkspace'])->name('settings.workspace');
        Route::put('settings/notifications', [SettingsController::class, 'updateNotifications'])->name('settings.notifications');
        Route::put('settings/groups', [GroupController::class, 'update'])->name('settings.groups.update');
        Route::delete('settings/groups', [GroupController::class, 'destroy'])->name('settings.groups.destroy');
        Route::get('settings/api-key', [SettingsController::class, 'showApiKey'])->name('settings.api-key');
        Route::post('settings/api-key', [SettingsController::class, 'regenerateApiKey'])->name('settings.api-key.regenerate');
        Route::delete('settings/history', [SettingsController::class, 'clearHistory'])->name('settings.history');
        Route::delete('settings/account', [SettingsController::class, 'destroyAccount'])->middleware('throttle:sensitive')->name('settings.account');
    });

    Route::middleware('can:administer')->group(function (): void {
        Route::get('admin', [AdminController::class, 'show'])->name('admin');
        Route::put('app/admin/settings', [AdminController::class, 'updateSettings'])->name('app.admin.settings');
        Route::get('app/admin/update', [UpdateController::class, 'show'])->name('app.admin.update.show');
        Route::post('app/admin/update', [UpdateController::class, 'store'])->middleware('throttle:sensitive')->name('app.admin.update.store');
        Route::post('app/admin/update/check', [UpdateController::class, 'check'])->middleware('throttle:sensitive')->name('app.admin.update.check');
        Route::patch('app/admin/users/{user}', [AdminController::class, 'updateUser'])->name('app.admin.users.update');
        Route::delete('app/admin/users/{user}', [AdminController::class, 'destroyUser'])->name('app.admin.users.destroy');
    });
});
