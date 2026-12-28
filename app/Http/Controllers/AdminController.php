<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Monitor;
use App\Models\User;
use App\Services\EmailVerification;
use App\Services\GoogleLogin;
use App\Services\InstanceSettings;
use App\Services\Presenter;
use App\Services\Updates\ReleaseFeed;
use App\Services\Updates\UpdateRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function show(Request $request, Presenter $presenter, InstanceSettings $settings, ReleaseFeed $releases, UpdateRequest $updates, GoogleLogin $google): View
    {
        return view('app.admin', [
            'settings' => $settings->all(),
            'update' => $updates->notice(),
            'canCheckForUpdates' => $releases->isEnabled(),
            'users' => User::query()->with(['workspaces' => fn ($query) => $query->withCount('monitors')])->orderBy('name')->paginate(50),
            'monitors' => Monitor::query()->with('workspace.users')->latest('id')->paginate(50, pageName: 'monitors'),
            'google' => $google,
            'data' => $presenter->shell($request->user()),
        ]);
    }

    public function updateSettings(Request $request, InstanceSettings $settings, EmailVerification $verification): Response
    {
        $validated = $request->validate([
            'registration_open' => ['required', 'boolean'],
            'verify_email' => ['required', 'boolean'],
            'allow_private_targets' => ['required', 'boolean'],
            'workspace_limit' => ['required', 'integer', 'between:1,100'],
            'monitor_limit' => ['required', 'integer', 'between:1,10000'],
            'min_interval' => ['required', 'integer', Rule::in(array_keys(config('uptimer.intervals')))],
            'history_days' => ['required', 'integer', 'between:7,730'],
        ]);

        if ($validated['verify_email'] && ! $settings->verifyEmail() && ! $verification->canSend()) {
            throw ValidationException::withMessages(['verify_email' => 'This server doesn’t send email yet, so nobody could confirm their address. Set up MAIL_MAILER in .env first.']);
        }

        $settings->save([
            'registration_open' => (bool) $validated['registration_open'],
            'verify_email' => (bool) $validated['verify_email'],
            'allow_private_targets' => (bool) $validated['allow_private_targets'],
            'workspace_limit' => (int) $validated['workspace_limit'],
            'monitor_limit' => (int) $validated['monitor_limit'],
            'min_interval' => (int) $validated['min_interval'],
            'history_days' => (int) $validated['history_days'],
        ]);

        return response()->noContent();
    }

    public function updateUser(Request $request, User $user): Response
    {
        $validated = $request->validate(['role' => ['required', Rule::enum(Role::class)]]);
        $this->refuseOwnAccount($request, $user);

        $user->forceFill(['role' => $validated['role']])->save();

        return response()->noContent();
    }

    public function destroyUser(Request $request, User $user): Response
    {
        $this->refuseOwnAccount($request, $user);
        SettingsController::deleteUser($user);

        return response()->noContent();
    }

    /**
     * Keeps at least one admin on the server at all times.
     */
    private function refuseOwnAccount(Request $request, User $user): void
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'You can’t do that to your own account here.']);
        }
    }
}
