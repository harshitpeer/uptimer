<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Signs people in with their Google account. Off until the server has a
 * Google client ID and secret in .env.
 */
class GoogleLogin
{
    public function __construct(private InstanceSettings $settings, private AccountCreator $accounts, private EmailVerification $verification) {}

    public function isEnabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    /**
     * Where to send the browser to pick a Google account.
     */
    public function authorizationUrl(string $state, #[\SensitiveParameter] string $verifier): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->callbackUrl(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ]);
    }

    public function callbackUrl(): string
    {
        return route('login.google.callback');
    }

    /**
     * Swap the code Google sent back for the person's details.
     *
     * @return array{id: string, email: string, name: string}
     */
    public function profile(#[\SensitiveParameter] string $code, #[\SensitiveParameter] string $verifier): array
    {
        $token = Http::asForm()->acceptJson()->connectTimeout(5)->timeout(10)
            ->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $this->callbackUrl(),
                'code_verifier' => $verifier,
            ])->throw()->json('access_token');

        $profile = Http::withToken((string) $token)->acceptJson()->connectTimeout(5)->timeout(10)
            ->get('https://openidconnect.googleapis.com/v1/userinfo')->throw()->json();

        if (blank($profile['sub'] ?? null) || blank($profile['email'] ?? null)) {
            throw new RuntimeException('Google did not send an account ID and email address.');
        }

        // Without this, an address somebody only typed in could open another person's account.
        if (($profile['email_verified'] ?? false) !== true) {
            throw ValidationException::withMessages(['email' => 'Google hasn’t verified your email address yet. Verify it with Google, then try again.']);
        }

        return [
            'id' => (string) $profile['sub'],
            'email' => Str::lower($profile['email']),
            'name' => (string) ($profile['name'] ?? ''),
        ];
    }

    /**
     * Find the account for a Google profile, or make one if sign-up is open.
     *
     * @param  array{id: string, email: string, name: string}  $profile
     */
    public function account(array $profile, string $timezone): User
    {
        // The ID never changes, while the email address can change on either side.
        if ($user = User::firstWhere('google_id', $profile['id'])) {
            return $this->confirmOwner($user, $profile['email']);
        }

        if ($user = User::firstWhere('email', $profile['email'])) {
            if ($user->google_id !== null) {
                throw ValidationException::withMessages(['email' => 'The account with that email address is connected to a different Google account.']);
            }

            $user->google_id = $profile['id'];
            $this->confirmOwner($user, $profile['email'])->save();

            return $user;
        }

        if (! $this->settings->registrationOpen()) {
            throw ValidationException::withMessages(['email' => "There is no account for {$profile['email']}, and sign-up is closed on this server. Ask its admin for an account."]);
        }

        $name = Str::limit(trim($profile['name']), 60, '');

        return $this->accounts->create(
            name: $name !== '' ? $name : Str::limit(Str::before($profile['email'], '@'), 60, ''),
            email: $profile['email'],
            timezone: $timezone,
            googleId: $profile['id'],
        );
    }

    /**
     * Google proves who owns the address. If nobody had confirmed it before,
     * whoever set the password may be somebody else, so shut them out.
     */
    private function confirmOwner(User $user, string $email): User
    {
        if ($user->email !== $email || ! $this->verification->isRequiredFor($user)) {
            return $user;
        }

        $user->assignNewApiKey();
        $user->forceFill([
            'password' => null,
            'remember_token' => Str::random(60),
            'email_verified_at' => now(),
        ])->save();
        $user->endSessions();

        return $user;
    }
}
