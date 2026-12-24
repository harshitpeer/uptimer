<?php

use App\Models\Monitor;
use App\Models\User;
use App\Models\Workspace;
use App\Services\InstanceSettings;
use App\Services\Monitoring\HttpProber;
use App\Services\Monitoring\TargetGuard;
use Illuminate\Support\Facades\Http;

it('recognises private and special addresses', function (string $address) {
    expect(app(TargetGuard::class)->isPublic($address))->toBeFalse();
})->with(['127.0.0.1', '10.0.0.5', '172.16.3.4', '192.168.1.1', '169.254.169.254', '100.64.0.1', '0.0.0.0', '::1', 'fd00::1', 'fe80::1', '::ffff:127.0.0.1', '64:ff9b::7f00:1', '2002:7f00:1::']);

it('allows public addresses', function (string $address) {
    expect(app(TargetGuard::class)->isPublic($address))->toBeTrue();
})->with(['1.1.1.1', '2606:4700:4700::1111']);

it('refuses private targets for members when saving', function (string $url) {
    $this->actingAs(User::factory()->create())
        ->postJson(route('app.monitors.store'), ['name' => 'Inside', 'url' => $url])
        ->assertJsonValidationErrorFor('url');
})->with(['http://127.0.0.1', 'http://localhost:8080', 'http://[::1]/', 'http://2130706433/', 'http://169.254.169.254/latest']);

it('lets admins, and members once allowed, monitor private targets', function () {
    $save = fn (User $user) => $this->actingAs($user)->postJson(route('app.monitors.store'), ['name' => 'Inside', 'url' => 'http://127.0.0.1'])->status();

    expect($save(User::factory()->admin()->create()))->toBe(201);

    app(InstanceSettings::class)->save(['allow_private_targets' => true]);
    expect($save(User::factory()->create()))->toBe(201);
});

it('blocks the request itself, not only the form', function () {
    Http::allowStrayRequests();
    $workspace = Workspace::factory()->has(User::factory())->create();
    $monitor = Monitor::factory()->for($workspace)->create(['url' => 'http://127.0.0.1:9/']);

    $result = app(HttpProber::class)->probe(collect([$monitor]))[$monitor->id];

    expect($result->error)->toBe('Private network addresses are not allowed on this server');
});
