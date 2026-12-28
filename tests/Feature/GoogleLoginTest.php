<?php

use App\Enums\Role;
use App\Models\User;
use App\Services\InstanceSettings;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret']);
});

/**
 * Go to Google and come back as the given person.
 *
 * @param  array<string, mixed>  $profile
 */
function logInWithGoogle(array $profile = [], string $timezone = 'UTC'): TestResponse
{
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token']),
        'openidconnect.googleapis.com/v1/userinfo' => Http::response([
            'sub' => '1001', 'email' => 'Kim@Example.com', 'email_verified' => true, 'name' => 'Kim Lee', ...$profile,
        ]),
    ]);

    return test()->get(route('login.google.callback', ['code' => 'test-code', 'state' => startGoogleLogin($timezone)['state']]));
}

/**
 * @return array<string, string>
 */
function startGoogleLogin(string $timezone = 'UTC'): array
{
    $location = test()->get(route('login.google', ['timezone' => $timezone]))->assertRedirect()->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

    return $query;
}

it('is hidden until Google details are set', function () {
    $this->get(route('login'))->assertSee('Continue with Google');

    config(['services.google.client_secret' => null]);
    $this->get(route('login'))->assertDontSee('Continue with Google');
    $this->get(route('login.google'))->assertNotFound();
    $this->get(route('login.google.callback'))->assertNotFound();
});

it('creates an account when sign-up is open', function () {
    app(InstanceSettings::class)->save(['registration_open' => true]);

    logInWithGoogle(timezone: 'Asia/Calcutta')->assertRedirect(route('dashboard'));

    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user)->name->toBe('Kim Lee')->email->toBe('kim@example.com')->role->toBe(Role::Member)
        ->timezone->toBe('Asia/Kolkata')->hasPassword()->toBeFalse();
});

it('creates no account while sign-up is closed', function () {
    logInWithGoogle()->assertRedirect(route('login'))->assertSessionHas('flash');

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

it('logs in to the existing account with the same email, even while sign-up is closed', function () {
    $user = User::factory()->create(['email' => 'kim@example.com', 'remember_token' => null]);

    logInWithGoogle()->assertRedirect(route('dashboard'))->assertSessionHas('flash');

    $this->assertAuthenticatedAs($user);
    expect(User::count())->toBe(1)->and(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

it('still finds the account after the email changes', function () {
    $user = User::factory()->create(['email' => 'new@example.com', 'google_id' => '1001']);

    logInWithGoogle();

    $this->assertAuthenticatedAs($user);
});

it('refuses profiles that do not prove who somebody is', function (array $profile, ?string $connectedTo) {
    User::factory()->create(['email' => 'kim@example.com', 'google_id' => $connectedTo]);

    logInWithGoogle($profile)->assertRedirect(route('login'));

    $this->assertGuest();
})->with([
    'unverified email' => [['email_verified' => false], null],
    'no account ID' => [['sub' => null], null],
    'email connected to another Google account' => [[], '2002'],
]);

it('refuses a login this browser did not start', function () {
    User::factory()->create(['email' => 'kim@example.com']);
    startGoogleLogin();

    $this->get(route('login.google.callback', ['code' => 'test-code', 'state' => 'forged']))->assertRedirect(route('login'));

    $this->assertGuest();
    Http::assertNothingSent();
});

it('goes back to the login page when Google login is cancelled or fails', function () {
    $this->get(route('login.google.callback', ['error' => 'access_denied', 'state' => startGoogleLogin()['state']]))
        ->assertRedirect(route('login'))->assertSessionHas('flash', 'Google login was cancelled.');

    Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);
    $this->get(route('login.google.callback', ['code' => 'old', 'state' => startGoogleLogin()['state']]))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('proves to Google that the same browser came back', function () {
    $query = startGoogleLogin();
    Http::fake(['*' => Http::response([], 500)]);

    $this->get(route('login.google.callback', ['code' => 'test-code', 'state' => $query['state']]));

    Http::assertSent(fn (Request $request): bool => $request['redirect_uri'] === $query['redirect_uri']
        && rtrim(strtr(base64_encode(hash('sha256', $request['code_verifier'], true)), '+/', '-_'), '=') === $query['code_challenge']);
});

it('refuses password login for an account without a password', function (string $password) {
    User::factory()->create(['email' => 'kim@example.com', 'password' => null]);

    $this->post(route('login'), ['email' => 'kim@example.com', 'password' => $password])->assertSessionHasErrors();

    $this->assertGuest();
})->with(['empty' => '', 'a guess' => 'password']);

it('lets somebody without a password set one, and asks for it from then on', function () {
    $user = User::factory()->create(['password' => null, 'google_id' => '1001']);
    $this->actingAs($user)->get(route('settings'))->assertOk()->assertSee('Set password')->assertDontSee('Current password');

    $this->putJson(route('app.settings.password'), ['password' => 'long-enough-1'])->assertSuccessful();
    expect(Hash::check('long-enough-1', $user->refresh()->password))->toBeTrue();

    $this->putJson(route('app.settings.password'), ['password' => 'long-enough-2'])->assertJsonValidationErrorFor('current_password');
});

it('lets somebody without a password delete their account', function () {
    $user = User::factory()->create(['password' => null, 'google_id' => '1001']);

    $this->actingAs($user)->deleteJson(route('app.settings.account'))->assertSuccessful();

    expect(User::count())->toBe(0);
});
