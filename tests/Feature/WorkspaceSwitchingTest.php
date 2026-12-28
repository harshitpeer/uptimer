<?php

use App\Models\Monitor;
use App\Models\User;
use App\Models\Workspace;
use App\Services\InstanceSettings;
use App\Services\WorkspaceService;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->first = $this->user->workspace;
    $this->actingAs($this->user);
});

/**
 * Another workspace for the user, without opening it.
 */
function addWorkspace(User $user, string $name = 'Second'): Workspace
{
    return Workspace::factory()->hasAttached($user, [], 'users')->create(['name' => $name]);
}

it('creates a workspace with email alerts and opens it', function () {
    $this->postJson(route('app.workspaces.store'), ['name' => 'Client work'])->assertCreated();

    $workspace = $this->user->refresh()->workspace;
    expect($workspace)->name->toBe('Client work')
        ->and($workspace->integrations()->sole()->config)->toBe(['recipients' => $this->user->email])
        ->and($this->user->workspaces()->count())->toBe(2);
});

it('rejects a workspace name that is too short or too long', function (string $name) {
    $this->postJson(route('app.workspaces.store'), ['name' => $name])->assertJsonValidationErrorFor('name');
    expect($this->user->workspaces()->count())->toBe(1);
})->with(['empty' => '', 'one letter' => 'a', 'too long' => str_repeat('a', 41)]);

it('stops at the workspace limit the admin set', function () {
    app(InstanceSettings::class)->save(['workspace_limit' => 2]);

    $this->postJson(route('app.workspaces.store'), ['name' => 'Second'])->assertCreated();
    $this->postJson(route('app.workspaces.store'), ['name' => 'Third'])
        ->assertJsonValidationErrors(['name' => 'You’ve reached the limit of 2 workspaces.']);
    expect($this->user->workspaces()->count())->toBe(2);
});

it('lets an admin change the workspace limit', function () {
    $settings = ['registration_open' => false, 'verify_email' => false, 'allow_private_targets' => false, 'monitor_limit' => 20, 'min_interval' => 30, 'history_days' => 180];
    $this->actingAs(User::factory()->admin()->create());

    $this->putJson(route('app.admin.settings'), [...$settings, 'workspace_limit' => 0])->assertJsonValidationErrorFor('workspace_limit');
    $this->putJson(route('app.admin.settings'), [...$settings, 'workspace_limit' => 7])->assertSuccessful();
    expect(app(InstanceSettings::class)->workspaceLimit())->toBe(7);
});

it('shows only the open workspace’s monitors after switching', function () {
    $second = addWorkspace($this->user);
    Monitor::factory()->for($this->first)->create(['name' => 'In first']);
    Monitor::factory()->for($second)->create(['name' => 'In second']);

    $this->putJson(route('app.workspaces.open', $second))->assertNoContent();

    $this->actingAs($this->user->fresh())->getJson(route('app.overview'))
        ->assertJsonPath('workspace.id', $second->id)
        ->assertJsonCount(2, 'workspaces')
        ->assertJsonCount(1, 'monitors')
        ->assertJsonPath('monitors.0.name', 'In second');
});

it('hides workspaces the user is not in', function () {
    $other = Workspace::factory()->create();

    $this->putJson(route('app.workspaces.open', $other))->assertNotFound();
    $this->deleteJson(route('app.workspaces.destroy', $other))->assertNotFound();
    $this->getJson(route('app.overview'), ['X-Workspace' => $other->id])->assertUnprocessable();
    expect($other->fresh())->not->toBeNull()->and($this->user->refresh()->workspace_id)->toBe($this->first->id);
});

it('saves to the workspace a tab was opened in, not the one open now', function () {
    $second = addWorkspace($this->user);
    app(WorkspaceService::class)->open($this->user, $second);

    $this->postJson(route('app.monitors.store'), ['name' => 'Shop', 'url' => 'https://example.com'], ['X-Workspace' => $this->first->id])->assertCreated();

    expect(Monitor::sole()->workspace_id)->toBe($this->first->id)
        ->and($this->user->refresh()->workspace_id)->toBe($second->id);
});

it('opens the right workspace when a link points at its monitor', function () {
    $monitor = Monitor::factory()->for(addWorkspace($this->user))->create();

    $this->get(route('monitors.show', $monitor))->assertOk();
    expect($this->user->refresh()->workspace_id)->toBe($monitor->workspace_id);
});

it('keeps the API on the first workspace unless a request names another', function () {
    $second = addWorkspace($this->user);
    Monitor::factory()->for($this->first)->create(['name' => 'In first']);
    Monitor::factory()->for($second)->create(['name' => 'In second']);
    app(WorkspaceService::class)->open($this->user, $second);
    $key = $this->user->api_key;
    auth()->logout();

    $this->withToken($key)->getJson('api/v1/monitors')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'In first');
    $this->withToken($key)->getJson('api/v1/monitors', ['X-Workspace' => $second->id])->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'In second');
});

it('deletes the open workspace and keeps the account in another', function () {
    $second = addWorkspace($this->user);
    Monitor::factory()->for($this->first)->create();

    $this->deleteJson(route('app.workspaces.destroy', $this->first))->assertNoContent();

    expect($this->user->fresh()->workspace_id)->toBe($second->id)
        ->and($this->first->fresh())->toBeNull()
        ->and(Monitor::count())->toBe(0);
});

it('will not delete the only workspace, or one other people use', function () {
    $this->deleteJson(route('app.workspaces.destroy', $this->first))->assertUnprocessable();

    addWorkspace($this->user);
    $colleague = User::factory()->for($this->first)->create();
    $this->deleteJson(route('app.workspaces.destroy', $this->first))->assertUnprocessable();

    expect($this->first->fresh())->not->toBeNull()->and($colleague->fresh())->not->toBeNull();
});

it('deletes every workspace along with the account', function () {
    addWorkspace($this->user);

    $this->deleteJson(route('app.settings.account'), ['current_password' => 'password'])->assertSuccessful();
    expect(Workspace::count())->toBe(0);
});

it('puts existing accounts in the workspace they already had', function () {
    $migration = require glob(database_path('migrations/*_create_user_workspace_table.php'))[0];
    $migration->down();
    $migration->up();

    expect($this->user->workspaces()->sole()->id)->toBe($this->first->id);
});
