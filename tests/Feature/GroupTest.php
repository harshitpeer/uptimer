<?php

use App\Models\Monitor;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->workspace = $this->user->workspace;
    $this->workspace->forceFill(['group_names' => ['Core API', 'Web & apps', 'Infrastructure']])->save();
    $this->actingAs($this->user);
});

/**
 * @return list<string>
 */
function groupsShown(): array
{
    return test()->getJson(route('app.shell'))->assertOk()->json('groups');
}

it('renames a group along with its monitors', function () {
    $monitor = Monitor::factory()->for($this->workspace)->create(['group_name' => 'Core API']);
    $elsewhere = Monitor::factory()->create(['group_name' => 'Core API']);

    $this->putJson(route('app.settings.groups.update'), ['group' => 'Core API', 'name' => 'Back/end'])->assertNoContent();

    expect($monitor->refresh()->group_name)->toBe('Back/end')
        ->and($elsewhere->refresh()->group_name)->toBe('Core API')
        ->and(groupsShown())->toBe(['Back/end', 'Web & apps', 'Infrastructure']);
});

it('lets a rename change only the capitals', function () {
    $this->putJson(route('app.settings.groups.update'), ['group' => 'Core API', 'name' => 'core api'])->assertNoContent();

    expect(groupsShown())->toBe(['core api', 'Web & apps', 'Infrastructure']);
});

it('refuses a new name that is taken, empty or too long', function (string $name, string $message) {
    $this->putJson(route('app.settings.groups.update'), ['group' => 'Core API', 'name' => $name])
        ->assertJsonValidationErrors(['name' => $message]);

    expect(groupsShown())->toBe(['Core API', 'Web & apps', 'Infrastructure']);
})->with([
    'taken' => ['infrastructure', 'already a group called Infrastructure'],
    'empty' => [' ', 'Give the group a name'],
    'too long' => [str_repeat('a', 41), 'Give the group a name'],
]);

it('moves the monitors of a deleted group to another', function () {
    $moved = Monitor::factory()->for($this->workspace)->create(['group_name' => 'Core API']);
    $similar = Monitor::factory()->for($this->workspace)->create(['group_name' => 'core api']);

    $this->deleteJson(route('app.settings.groups.destroy'), ['group' => 'Core API', 'move_to' => 'Infrastructure'])->assertNoContent();

    expect($moved->refresh()->group_name)->toBe('Infrastructure')
        ->and($similar->refresh()->group_name)->toBe('core api')
        ->and(groupsShown())->not->toContain('Core API');
});

it('keeps the monitors of a deleted group without one if asked', function () {
    $monitor = Monitor::factory()->for($this->workspace)->create(['group_name' => 'Core API']);

    $this->deleteJson(route('app.settings.groups.destroy'), ['group' => 'Core API', 'move_to' => null])->assertNoContent();

    expect($monitor->refresh()->group_name)->toBeNull()->and(groupsShown())->toBe(['Web & apps', 'Infrastructure']);
});

it('deletes a group only when told where its monitors go', function (array $choice) {
    $monitor = Monitor::factory()->for($this->workspace)->create(['group_name' => 'Core API']);

    $this->deleteJson(route('app.settings.groups.destroy'), ['group' => 'Core API', ...$choice])->assertJsonValidationErrorFor('move_to');

    expect($monitor->refresh()->group_name)->toBe('Core API')->and(groupsShown())->toContain('Core API');
})->with(['not told' => [[]], 'itself' => [['move_to' => 'Core API']], 'an unknown group' => [['move_to' => 'Elsewhere']]]);

it('refuses to change a group that does not exist', function () {
    $this->putJson(route('app.settings.groups.update'), ['group' => 'Gone', 'name' => 'Back'])->assertJsonValidationErrorFor('group');
    $this->deleteJson(route('app.settings.groups.destroy'), ['group' => 'Gone', 'move_to' => null])->assertJsonValidationErrorFor('group');
});

it('deletes every group', function () {
    foreach (['Core API', 'Web & apps', 'Infrastructure'] as $group) {
        $this->deleteJson(route('app.settings.groups.destroy'), ['group' => $group, 'move_to' => null])->assertNoContent();
    }

    expect(groupsShown())->toBe([]);
});

it('starts a new workspace without groups', function () {
    $this->postJson(route('app.workspaces.store'), ['name' => 'Second'])->assertCreated();

    $this->actingAs($this->user->fresh());
    expect(groupsShown())->toBe([]);
});

it('adds a monitor without a group, and takes one out of its group', function () {
    $id = $this->postJson(route('app.monitors.store'), ['name' => 'Shop', 'url' => 'https://example.com'])
        ->assertCreated()->assertJsonPath('group', null)->json('id');

    $this->patchJson(route('app.monitors.update', $id), ['group' => 'Core API'])->assertOk()->assertJsonPath('group', 'Core API');
    $this->patchJson(route('app.monitors.update', $id), ['name' => 'Store'])->assertOk()->assertJsonPath('group', 'Core API');
    $this->patchJson(route('app.monitors.update', $id), ['group' => ''])->assertOk()->assertJsonPath('group', null);
});
