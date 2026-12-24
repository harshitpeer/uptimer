<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Services\AccountCreator;
use App\Services\InstanceSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function create(InstanceSettings $settings): View|RedirectResponse
    {
        if (! $settings->registrationOpen()) {
            return redirect()->route('login')->with('flash', 'Sign-up is closed on this server. Ask its admin for an account.');
        }

        return view('auth.register');
    }

    public function store(RegisterRequest $request, AccountCreator $accounts): RedirectResponse
    {
        $user = $accounts->create(
            name: $request->validated('name'),
            email: $request->validated('email'),
            password: $request->validated('password'),
            timezone: $request->validated('timezone') ?? 'UTC',
        );

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('flash', 'Welcome to Uptimer! Your workspace is ready.');
    }
}
