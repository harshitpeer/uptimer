<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\GoogleLogin;
use App\Services\Timezones;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class GoogleLoginController extends Controller
{
    private const string SESSION_KEY = 'google_login';

    public function redirect(Request $request, GoogleLogin $google): RedirectResponse
    {
        abort_unless($google->isEnabled(), 404);

        $attempt = [
            'state' => Str::random(40),
            'verifier' => Str::random(64),
            'timezone' => Timezones::current($request->query('timezone')) ?? 'UTC',
        ];
        $request->session()->put(self::SESSION_KEY, $attempt);

        return redirect()->away($google->authorizationUrl($attempt['state'], $attempt['verifier']));
    }

    public function callback(Request $request, GoogleLogin $google): RedirectResponse
    {
        abort_unless($google->isEnabled(), 404);

        $attempt = $request->session()->pull(self::SESSION_KEY);
        $state = $request->query('state');
        $code = $request->query('code');

        // Only finish a login that this browser started.
        if ($attempt === null || ! is_string($state) || ! hash_equals($attempt['state'], $state)) {
            return $this->backToLogin('That Google login has expired. Try again.');
        }

        if (! is_string($code) || $code === '') {
            return $this->backToLogin('Google login was cancelled.');
        }

        try {
            $profile = $google->profile($code, $attempt['verifier']);
            $user = $google->account($profile, $attempt['timezone']);
        } catch (ValidationException $exception) {
            return $this->backToLogin($exception->getMessage());
        } catch (HttpClientException|RuntimeException $exception) {
            report($exception);

            return $this->backToLogin('Google login didn’t work. Try again, or log in with your password.');
        }

        $lostPassword = $user->wasChanged('password');
        $wasConnected = $user->wasChanged('google_id');
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        if ($user->wasRecentlyCreated) {
            return redirect()->route('dashboard')->with('flash', 'Welcome to Uptimer! Your workspace is ready.');
        }

        $response = redirect()->intended(route('dashboard'));

        if ($lostPassword) {
            return $response->with('flash', 'Your email address is confirmed. It had never been confirmed before, so the old password and API key no longer work.');
        }

        return $wasConnected
            ? $response->with('flash', 'You already had an account here, so Google is now connected to it.')
            : $response;
    }

    private function backToLogin(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('flash', $message);
    }
}
