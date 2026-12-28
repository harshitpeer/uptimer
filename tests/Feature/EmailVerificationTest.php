<?php

use App\Models\User;
use App\Services\InstanceSettings;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(function () {
    Notification::fake();
    app(InstanceSettings::class)->save(['registration_open' => true, 'verify_email' => true]);
});

function verificationLink(User $user): string
{
    return Notification::sent($user, VerifyEmail::class)->last()->toMail($user)->actionUrl;
}

it('keeps new members out until they open the link', function () {
    $this->post(route('register'), ['name' => 'Kim Lee', 'email' => 'kim@example.com', 'password' => 'long-enough-1', 'terms' => '1'])
        ->assertRedirect(route('verification.notice'));
    $user = User::sole();

    $this->get(route('verification.notice'))->assertOk()->assertSee('kim@example.com');
    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    $this->getJson(route('app.settings.api-key'))->assertConflict();

    $this->get(verificationLink($user))->assertRedirect(route('dashboard'));
    $this->get(route('dashboard'))->assertOk();
});

it('asks nobody to confirm while the setting is off', function () {
    app(InstanceSettings::class)->save(['verify_email' => false]);

    $this->post(route('register'), ['name' => 'Kim Lee', 'email' => 'kim@example.com', 'password' => 'long-enough-1', 'terms' => '1'])
        ->assertRedirect(route('dashboard'));

    Notification::assertNothingSent();
    $this->get(route('dashboard'))->assertOk();
});

it('never locks out an admin', function () {
    $this->actingAs(User::factory()->admin()->unverified()->create())->get(route('dashboard'))->assertOk();
});

it('refuses links that are old, changed or for another account', function (Closure $link) {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->post(route('verification.send'));

    $this->get($link->call($this, verificationLink($user)))->assertRedirect(route('verification.notice'));

    expect($user->refresh()->hasVerifiedEmail())->toBeFalse();
})->with([
    'old' => [function (string $link) {
        $this->travel(61)->minutes();

        return $link;
    }],
    'changed' => [fn (string $link) => $link.'0'],
    'another account' => [function (string $link) {
        $this->actingAs(User::factory()->unverified()->create());

        return $link;
    }],
]);

it('lets somebody fix a mistyped address, with their password', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user);

    $this->put(route('verification.update'), ['email' => 'right@example.com', 'current_password' => 'nope'])->assertSessionHasErrors('current_password');
    $this->put(route('verification.update'), ['email' => 'right@example.com', 'current_password' => 'password'])->assertSessionHasNoErrors();

    expect($user->refresh()->email)->toBe('right@example.com');
    $this->get(verificationLink($user))->assertRedirect(route('dashboard'));
});

it('asks again after the email address changes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->putJson(route('app.settings.profile'), ['name' => $user->name, 'email' => 'new@example.com', 'current_password' => 'password'])->assertSuccessful();

    Notification::assertSentTo($user, VerifyEmail::class);
    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
});

it('takes a password reset as proof of the address', function () {
    $user = User::factory()->unverified()->create();

    $this->post(route('password.update'), ['token' => Password::createToken($user), 'email' => $user->email, 'password' => 'long-enough-1']);

    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
});

it('hands an unconfirmed account to the person Google says owns the address', function () {
    config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret', 'session.driver' => 'database']);
    $user = User::factory()->unverified()->create(['email' => 'kim@example.com']);
    $oldKey = $user->api_key;
    DB::table('sessions')->insert(['id' => 'stranger', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token']),
        'openidconnect.googleapis.com/v1/userinfo' => Http::response(['sub' => '1001', 'email' => 'kim@example.com', 'email_verified' => true, 'name' => 'Kim Lee']),
    ]);

    parse_str((string) parse_url($this->get(route('login.google'))->headers->get('Location'), PHP_URL_QUERY), $query);
    $this->get(route('login.google.callback', ['code' => 'test-code', 'state' => $query['state']]))->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    expect($user->refresh())->google_id->toBe('1001')->hasVerifiedEmail()->toBeTrue()->hasPassword()->toBeFalse()
        ->and($user->api_key)->not->toBe($oldKey)
        ->and(DB::table('sessions')->where('id', 'stranger')->exists())->toBeFalse();
});

it('can’t be turned on while the server sends no email', function () {
    app(InstanceSettings::class)->save(['verify_email' => false]);
    $settings = ['registration_open' => true, 'verify_email' => true, 'allow_private_targets' => false, 'workspace_limit' => 3, 'monitor_limit' => 20, 'min_interval' => 30, 'history_days' => 180];
    $this->actingAs(User::factory()->admin()->create());

    config(['mail.default' => 'log']);
    $this->putJson(route('app.admin.settings'), $settings)->assertJsonValidationErrorFor('verify_email');

    config(['mail.default' => 'smtp']);
    $this->putJson(route('app.admin.settings'), $settings)->assertSuccessful();
    expect(app(InstanceSettings::class)->verifyEmail())->toBeTrue();
});

it('keeps the account when the email can’t be sent', function () {
    Notification::swap(new ChannelManager(app()));
    config(['mail.default' => 'broken']);

    $this->post(route('register'), ['name' => 'Kim Lee', 'email' => 'kim@example.com', 'password' => 'long-enough-1', 'terms' => '1'])
        ->assertRedirect(route('verification.notice'))->assertSessionHasErrors('email');

    expect(Hash::check('long-enough-1', User::sole()->password))->toBeTrue();
    $this->post(route('verification.send'))->assertSessionHasErrors('email');
});
