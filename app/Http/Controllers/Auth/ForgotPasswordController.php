<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'string', 'email']], ['email' => 'Enter a valid email address.']);

        Password::sendResetLink(['email' => Str::lower($validated['email'])]);

        // The same answer either way, so this page can't be used to look people up.
        return back()->with('flash', 'If an account exists for that address, a reset link is on its way.');
    }
}
