<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SettingsController;
use App\Models\User;
use App\Services\EmailVerification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EmailVerificationController extends Controller
{
    public function show(Request $request, EmailVerification $verification): View|RedirectResponse
    {
        if (! $verification->isRequiredFor($request->user())) {
            return redirect()->route('dashboard');
        }

        return view('auth.verify-email', ['user' => $request->user()]);
    }

    public function send(Request $request, EmailVerification $verification): RedirectResponse
    {
        if ($verification->isRequiredFor($request->user())) {
            $verification->send($request->user());
        }

        return back()->with('flash', 'A new link is on its way.');
    }

    /**
     * For somebody who mistyped their address and can't get the email.
     */
    public function update(Request $request, EmailVerification $verification): RedirectResponse
    {
        $user = $request->user();
        abort_unless($verification->isRequiredFor($user), 403);

        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            ...SettingsController::currentPasswordRules($user),
        ]);

        $user->update(['email' => $validated['email']]);
        $verification->send($user);

        return back()->with('flash', 'Address changed. A new link is on its way.');
    }

    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = $request->user();

        if (! $request->hasValidSignature() || (string) $user->getKey() !== $id || ! hash_equals(sha1($user->email), $hash)) {
            return redirect()->route('verification.notice')->with('flash', 'That link has expired or is for another account. Ask for a new one.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->intended(route('dashboard'))->with('flash', 'Thanks, your email address is confirmed.');
    }
}
