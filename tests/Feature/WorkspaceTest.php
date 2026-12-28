<?php

use App\Mail\ConfirmSubscriptionMail;
use App\Models\Incident;
use App\Models\Integration;
use App\Models\Monitor;
use App\Models\User;
use App\Services\InstanceSettings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->user = User::factory()->admin()->create();
    $this->actingAs($this->user);
});

it('shows every page', function (string $route) {
    $monitor = Monitor::factory()->up()->for($this->user->workspace)->create();
    Incident::factory()->for($monitor)->create();

    $this->get(route($route))->assertOk();
    $this->get(route('monitors.show', $monitor))->assertOk();
})->with(['dashboard', 'incidents', 'integrations', 'settings', 'admin']);

it('adds, edits, pauses and deletes a monitor', function () {
    Integration::factory()->for($this->user->workspace)->create();

    $this->postJson(route('app.monitors.store'), ['name' => 'Shop', 'url' => 'example.com/health', 'interval' => 60, 'channels' => ['email']])->assertCreated();
    $monitor = Monitor::sole();
    expect($monitor->url)->toBe('https://example.com/health');

    $this->patchJson(route('app.monitors.update', $monitor), ['name' => 'Store'])->assertOk();
    $this->putJson(route('app.monitors.pause', $monitor), ['paused' => true])->assertSuccessful();
    expect($monitor->refresh())->name->toBe('Store')->is_paused->toBeTrue()->channels->toBe(['email']);

    $this->deleteJson(route('app.monitors.destroy', $monitor))->assertSuccessful();
    expect(Monitor::count())->toBe(0);
});

it('pauses until a time given in any timezone', function () {
    $this->travelTo('2026-06-10 12:00:00');
    $monitor = Monitor::factory()->for($this->user->workspace)->create();

    $this->putJson(route('app.monitors.pause', $monitor), ['paused' => true, 'until' => '2026-06-10T18:30:00+05:30'])
        ->assertOk()->assertJsonPath('pausedUntil', 1781096400000);
    expect($monitor->refresh()->paused_until->toDateTimeString())->toBe('2026-06-10 13:00:00');

    $this->putJson(route('app.monitors.pause', $monitor), ['paused' => true])->assertOk();
    expect($monitor->refresh())->is_paused->toBeTrue()->paused_until->toBeNull();
});

it('refuses a pause that ends in the past or too far away', function (string $until) {
    $this->travelTo('2026-06-10 12:00:00');
    $monitor = Monitor::factory()->for($this->user->workspace)->create();

    $this->putJson(route('app.monitors.pause', $monitor), ['paused' => true, 'until' => $until])->assertJsonValidationErrorFor('until');
    expect($monitor->refresh()->is_paused)->toBeFalse();
})->with(['2026-06-10T11:59:00Z', '2027-06-11T12:00:00Z', 'soon-ish']);

it('checks a monitor on request, but not twice in a row', function () {
    $monitor = Monitor::factory()->up()->for($this->user->workspace)->create(['url' => 'https://example.com/health']);
    $monitor->forceFill(['next_check_at' => now()->timestamp + 600])->save();
    Http::fake(['https://example.com/health' => Http::response('', 503)]);

    $this->postJson(route('app.monitors.check', $monitor))->assertOk()->assertJson(['passed' => false, 'error' => 'HTTP 503 response']);
    $this->postJson(route('app.monitors.check', $monitor))->assertUnprocessable();
    expect($monitor->checks()->count())->toBe(1);

    $this->travel(10)->seconds();
    $this->postJson(route('app.monitors.check', $monitor))->assertOk();
    expect($monitor->checks()->count())->toBe(2);
});

it('does not check a paused monitor on request', function () {
    $monitor = Monitor::factory()->for($this->user->workspace)->create();
    $monitor->forceFill(['is_paused' => true])->save();

    $this->postJson(route('app.monitors.check', $monitor))->assertUnprocessable()->assertJsonPath('message', 'Resume this monitor to check it.');
    expect($monitor->checks()->count())->toBe(0);
});

it('stops at the monitor limit', function () {
    app(InstanceSettings::class)->save(['monitor_limit' => 1]);
    Monitor::factory()->for($this->user->workspace)->create();

    $this->postJson(route('app.monitors.store'), ['name' => 'One more', 'url' => 'https://example.com'])->assertUnprocessable();
    expect(Monitor::count())->toBe(1);
});

it('hides other workspaces’ content', function () {
    $incident = Incident::factory()->create();
    $monitor = $incident->monitor;

    $this->get(route('monitors.show', $monitor))->assertNotFound();
    $this->getJson(route('app.monitors.data', $monitor))->assertNotFound();
    $this->patchJson(route('app.monitors.update', $monitor), ['name' => 'Mine now'])->assertNotFound();
    $this->postJson(route('app.monitors.check', $monitor))->assertNotFound();
    $this->deleteJson(route('app.monitors.destroy', $monitor))->assertNotFound();
    $this->postJson(route('app.incidents.acknowledge', $incident))->assertNotFound();
    $this->getJson(route('app.overview'))->assertOk()->assertJsonCount(0, 'monitors')->assertJsonCount(0, 'incidents');
});

it('will not resolve an incident while checks still fail', function () {
    $incident = Incident::factory()->for(Monitor::factory()->for($this->user->workspace))->create();

    $this->postJson(route('app.incidents.updates', $incident), ['status' => 'Resolved', 'body' => 'All good'])->assertUnprocessable();
    $this->postJson(route('app.incidents.updates', $incident), ['status' => 'Identified', 'body' => 'Bad deploy'])->assertSuccessful();
    expect($incident->updates()->sole()->body)->toBe('Bad deploy')->and($incident->refresh()->resolved_at)->toBeNull();
});

it('connects a webhook, signs what it sends and never shows the secret', function () {
    Http::fake(['hooks.example.com/*' => Http::response()]);
    $monitor = Monitor::factory()->for($this->user->workspace)->create();

    $this->putJson(route('app.integrations.update', 'webhook'), ['webhook_url' => 'https://hooks.example.com/x', 'secret' => 'sshh-secret'])
        ->assertOk()->assertDontSee('sshh-secret');
    expect($monitor->refresh()->channels)->toContain('webhook');

    $this->postJson(route('app.integrations.test', 'webhook'))->assertSuccessful();
    Http::assertSent(fn ($request) => $request->header('X-Uptimer-Signature')[0] === 'sha256='.hash_hmac('sha256', $request->body(), 'sshh-secret'));

    $this->deleteJson(route('app.integrations.destroy', 'webhook'))->assertOk();
    expect($monitor->refresh()->channels)->not->toContain('webhook');
});

it('says so when a test alert fails', function () {
    Http::fake(['*' => Http::response('', 500)]);
    Integration::factory()->for($this->user->workspace)->create(['type' => 'webhook', 'config' => ['webhook_url' => 'https://hooks.example.com/private-token']]);

    $this->postJson(route('app.integrations.test', 'webhook'))->assertUnprocessable()->assertSee('HTTP 500')->assertDontSee('private-token');
});

it('serves the API to a valid key only', function () {
    auth()->logout();
    $this->getJson('api/v1/monitors')->assertUnauthorized();
    $this->withToken('wrong')->getJson('api/v1/monitors')->assertUnauthorized();

    $this->actingAs($this->user);
    $key = $this->getJson(route('app.settings.api-key'))->json('key');
    auth()->logout();

    $this->withToken($key);
    $id = $this->postJson('api/v1/monitors', ['name' => 'My API', 'url' => 'https://example.com'])->assertCreated()->json('data.id');
    $this->getJson('api/v1/monitors')->assertOk()->assertJsonPath('data.0.id', $id);
    $this->getJson("api/v1/monitors/{$id}/metrics?range=7d")->assertOk()->assertJsonPath('data.uptime_percent', null);
    $this->getJson("api/v1/monitors/{$id}/checks")->assertOk();
    $this->postJson("api/v1/monitors/{$id}/pause")->assertOk()->assertJsonPath('data.paused_until', null);
    $until = now()->addDay()->startOfSecond()->toIso8601String();
    $this->postJson("api/v1/monitors/{$id}/pause", ['until' => $until])->assertOk()->assertJsonPath('data.paused_until', $until);
    $this->postJson("api/v1/monitors/{$id}/resume")->assertOk()->assertJsonPath('data.paused_until', null);
    $this->getJson('api/v1/incidents')->assertOk();
});

it('keeps the status page private until it is published', function () {
    $workspace = $this->user->workspace;
    Monitor::factory()->up()->for($workspace)->create(['name' => 'Visible one']);
    Monitor::factory()->up()->for($workspace)->create(['name' => 'Hidden one', 'is_public' => false]);

    $this->get($workspace->statusUrl())->assertOk()->assertSee('This is a preview');
    auth()->logout();
    $this->get($workspace->statusUrl())->assertNotFound();

    $workspace->update(['status_page_enabled' => true]);
    $this->get($workspace->statusUrl())->assertOk()->assertSee('Visible one')->assertDontSee('Hidden one')->assertDontSee('This is a preview');
});

it('confirms subscribers by email and lets them leave', function () {
    Mail::fake();
    $workspace = $this->user->workspace;
    $workspace->update(['status_page_enabled' => true]);

    $this->postJson(route('subscribers.store', $workspace->slug), ['email' => 'fan@example.com'])->assertNoContent();
    Mail::assertQueued(ConfirmSubscriptionMail::class);

    $subscriber = $workspace->subscribers()->sole();
    expect($subscriber->confirmed_at)->toBeNull();
    $this->get(route('subscribers.confirm', $subscriber->token))->assertOk();
    expect($subscriber->refresh()->confirmed_at)->not->toBeNull();

    $this->get(route('subscribers.unsubscribe', $subscriber->token))->assertOk();
    expect($workspace->subscribers()->count())->toBe(1);
    $this->post(route('subscribers.unsubscribe', $subscriber->token))->assertOk();
    expect($workspace->subscribers()->count())->toBe(0);
});

it('lets a channel appear in more than one escalation step', function () {
    $save = fn (array $steps) => $this->putJson(route('app.policy.update'), ['steps' => $steps]);

    $save([['after' => 15, 'channels' => ['email']], ['after' => 5, 'channels' => ['email', 'sms']]])->assertSuccessful();
    expect($this->user->workspace->refresh()->escalationSteps())->toBe([
        ['after' => 5, 'channels' => ['email', 'sms']],
        ['after' => 15, 'channels' => ['email']],
    ]);

    $save([['after' => 5, 'channels' => []]])->assertUnprocessable();
    $save([])->assertSuccessful();
    expect($this->user->workspace->refresh()->escalationSteps())->toBe([]);
});
