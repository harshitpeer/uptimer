<?php

use App\Enums\Role;
use App\Models\Monitor;
use App\Models\User;
use App\Services\InstanceSettings;
use App\Services\WorkspaceService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('creates an admin from the command line', function () {
    $this->artisan('uptimer:admin', ['--name' => 'Sam', '--email' => 'Sam@Example.com', '--password' => 'long-enough-1', '--no-interaction' => true])->assertSuccessful();

    $user = User::sole();
    expect($user)->email->toBe('sam@example.com')->role->toBe(Role::Admin)
        ->and(Hash::check('long-enough-1', $user->password))->toBeTrue();
});

it('promotes an existing account and resets its password', function () {
    $user = User::factory()->create();

    $this->artisan('uptimer:admin', ['--email' => $user->email, '--password' => 'another-one-2', '--no-interaction' => true])->assertSuccessful();

    expect(User::count())->toBe(1)->and($user->refresh()->isAdmin())->toBeTrue()
        ->and(Hash::check('another-one-2', $user->password))->toBeTrue();
});

it('refuses bad admin details', function (array $options) {
    $this->artisan('uptimer:admin', [...$options, '--no-interaction' => true])->assertFailed();
    expect(User::count())->toBe(0);
})->with([
    'no email' => [[]],
    'bad email' => [['--email' => 'nope']],
    'weak password' => [['--email' => 'a@example.com', '--password' => 'short']],
]);

it('logs in and out', function () {
    $user = User::factory()->create();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors();
    $this->assertGuest();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);

    $this->post(route('logout'));
    $this->assertGuest();
});

it('keeps sign-up closed until an admin opens it', function () {
    $details = ['name' => 'Kim Lee', 'email' => 'kim@example.com', 'password' => 'long-enough-1', 'terms' => '1', 'timezone' => 'Asia/Kolkata'];

    $this->post(route('register'), $details);
    expect(User::count())->toBe(0);

    app(InstanceSettings::class)->save(['registration_open' => true]);
    $this->post(route('register'), $details)->assertRedirect(route('dashboard'));
    expect(User::sole())->role->toBe(Role::Member)->workspace->timezone->toBe('Asia/Kolkata');
});

it('never lets the browser timezone block sign-up', function (?string $sent, string $saved) {
    app(InstanceSettings::class)->save(['registration_open' => true]);

    $this->post(route('register'), ['name' => 'Kim Lee', 'email' => 'kim@example.com', 'password' => 'long-enough-1', 'terms' => '1', 'timezone' => $sent])
        ->assertRedirect(route('dashboard'));

    expect(User::sole())->timezone->toBe($saved)->workspace->timezone->toBe($saved);
})->with([
    'older name' => ['Asia/Calcutta', 'Asia/Kolkata'],
    'unknown name' => ['Etc/Unknown', 'UTC'],
    'not sent' => [null, 'UTC'],
]);

it('saves settings with an older timezone name', function () {
    $user = User::factory()->create();
    $workspace = $user->workspace;
    $this->actingAs($user);

    $this->putJson(route('app.settings.workspace'), [
        'name' => $workspace->name, 'slug' => $workspace->slug, 'default_interval' => 60, 'timezone' => 'Asia/Calcutta', 'status_page_enabled' => true,
    ])->assertSuccessful();

    expect($workspace->refresh()->timezone)->toBe('Asia/Kolkata');
});

it('refuses an unknown timezone in settings', function () {
    $user = User::factory()->create();
    $workspace = $user->workspace;

    $this->actingAs($user)->putJson(route('app.settings.workspace'), [
        'name' => $workspace->name, 'slug' => $workspace->slug, 'default_interval' => 60, 'timezone' => 'Etc/Unknown', 'status_page_enabled' => true,
    ])->assertJsonValidationErrorFor('timezone');
});

it('gives a new workspace the timezone of the current one', function () {
    $user = User::factory()->create(['timezone' => 'UTC']);
    $user->workspace->update(['timezone' => 'Asia/Kolkata']);

    app(WorkspaceService::class)->create($user, 'Second');

    expect($user->refresh()->workspace)->name->toBe('Second')->timezone->toBe('Asia/Kolkata');
});

it('sends a reset link without saying whether the account exists', function () {
    Notification::fake();
    $user = User::factory()->create();

    $known = $this->post(route('password.email'), ['email' => $user->email]);
    $unknown = $this->post(route('password.email'), ['email' => 'nobody@example.com']);

    expect($known->getSession()->get('flash'))->toBe($unknown->getSession()->get('flash'))->not->toBeNull();
    Notification::assertSentTo($user, ResetPassword::class);
});

it('needs the current password to change the email', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $details = ['name' => $user->name, 'email' => 'new@example.com'];

    $this->putJson(route('app.settings.profile'), $details)->assertJsonValidationErrorFor('current_password');
    $this->putJson(route('app.settings.profile'), [...$details, 'current_password' => 'password'])->assertSuccessful();
    expect($user->refresh()->email)->toBe('new@example.com');
});

it('keeps the admin page to admins', function () {
    $this->actingAs(User::factory()->create())->get(route('admin'))->assertForbidden();
    $this->putJson(route('app.admin.settings'), [])->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get(route('admin'))->assertOk();
});

it('deletes an account with everything in it', function () {
    $user = User::factory()->create();
    Monitor::factory()->for($user->workspace)->create();
    User::factory()->admin()->create();

    $this->actingAs($user)->deleteJson(route('app.settings.account'), ['current_password' => 'nope'])->assertUnprocessable();
    $this->deleteJson(route('app.settings.account'), ['current_password' => 'password'])->assertSuccessful();

    expect(User::find($user->id))->toBeNull()->and(Monitor::count())->toBe(0);
});

it('never leaves the server without an admin', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->deleteJson(route('app.settings.account'), ['current_password' => 'password'])->assertUnprocessable();
    expect($admin->fresh())->not->toBeNull();
});
