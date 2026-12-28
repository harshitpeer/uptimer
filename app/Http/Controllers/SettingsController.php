<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\WorkspaceRequest;
use App\Models\Check;
use App\Models\CheckRollup;
use App\Models\Incident;
use App\Models\User;
use App\Models\Workspace;
use App\Services\EmailVerification;
use App\Services\Presenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class SettingsController extends Controller
{
    public function show(Request $request, Presenter $presenter): View
    {
        return view('app.settings', [
            'user' => $request->user(),
            'workspace' => $request->user()->workspace,
            'maskedKey' => $this->mask($request->user()->api_key),
            'data' => $presenter->shell($request->user()),
        ]);
    }

    public function updateProfile(Request $request, EmailVerification $verification): Response
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ]);

        // The email address can reset the password, so changing it needs the password.
        if ($validated['email'] !== $user->email) {
            $request->validate(self::currentPasswordRules($user));
        }

        $user->update($validated);

        if ($user->wasChanged('email') && $verification->isRequiredFor($user)) {
            $verification->send($user);
        }

        return response()->noContent();
    }

    public function updatePassword(Request $request): Response
    {
        $validated = $request->validate([
            ...self::currentPasswordRules($request->user()),
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $validated['password'], 'remember_token' => Str::random(60)])->save();

        // Sign out everywhere else.
        $user->endSessions(except: $request->session()->getId());

        return response()->noContent();
    }

    public function updateWorkspace(WorkspaceRequest $request): Response
    {
        $request->user()->workspace->update($request->validated());

        return response()->noContent();
    }

    public function updateNotifications(Request $request): Response
    {
        $request->user()->workspace->update($request->validate([
            'notify_email' => ['required', 'boolean'],
            'notify_slack' => ['required', 'boolean'],
            'notify_sms' => ['required', 'boolean'],
            'weekly_digest' => ['required', 'boolean'],
            'realert_after_minutes' => ['required', 'integer', 'between:1,60'],
            'degraded_threshold_ms' => ['required', 'integer', 'between:100,10000'],
        ]));

        return response()->noContent();
    }

    public function showApiKey(Request $request): JsonResponse
    {
        return response()->json(['key' => $request->user()->api_key])->header('Cache-Control', 'no-store');
    }

    public function regenerateApiKey(Request $request): JsonResponse
    {
        $key = $request->user()->assignNewApiKey();
        $request->user()->save();

        return response()->json(['key' => $key])->header('Cache-Control', 'no-store');
    }

    public function clearHistory(Request $request): Response
    {
        $workspace = $request->user()->workspace;
        $ids = $workspace->monitors()->pluck('id');

        DB::transaction(function () use ($workspace, $ids): void {
            Incident::whereIn('monitor_id', $ids)->delete();
            Check::whereIn('monitor_id', $ids)->delete();
            CheckRollup::whereIn('monitor_id', $ids)->delete();
            $workspace->monitors()->update([
                'status' => 'pending', 'failure_streak' => 0, 'slow_streak' => 0, 'streak_started_at' => null,
                'last_checked_at' => null, 'last_response_ms' => null, 'next_check_at' => 0,
            ]);
        });

        return response()->noContent();
    }

    public function destroyAccount(Request $request): Response
    {
        $user = $request->user();
        $request->validate(self::currentPasswordRules($user));

        if ($user->isAdmin() && User::where('role', Role::Admin)->count() === 1) {
            throw ValidationException::withMessages([
                'current_password' => 'You are the only admin. Make someone else an admin first.',
            ]);
        }

        Auth::logout();
        self::deleteUser($user);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    /**
     * Their workspaces go too, unless somebody else is still in them.
     */
    public static function deleteUser(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $workspaces = $user->workspaces()->get();
            $user->delete();

            $workspaces->filter(fn (Workspace $workspace): bool => $workspace->users()->doesntExist())
                ->each(fn (Workspace $workspace) => $workspace->delete());
        });
    }

    /**
     * There is nothing to ask for when somebody only logs in with Google.
     *
     * @return array<string, list<string>>
     */
    public static function currentPasswordRules(User $user): array
    {
        return $user->hasPassword() ? ['current_password' => ['required', 'current_password']] : [];
    }

    private function mask(string $key): string
    {
        return substr($key, 0, 8).'••••••••••••'.substr($key, -4);
    }
}
