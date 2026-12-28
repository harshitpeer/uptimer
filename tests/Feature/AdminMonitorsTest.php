<?php

use App\Models\Monitor;
use App\Models\User;

it('lists every monitor with its owner', function () {
    $owner = User::factory()->create(['name' => 'Kim Lee', 'email' => 'kim@example.com']);
    Monitor::factory()->for($owner->workspace)->create(['name' => 'Kim’s shop', 'url' => 'https://shop.example.com']);

    $this->actingAs(User::factory()->admin()->create())->get(route('admin'))
        ->assertOk()
        ->assertSeeInOrder(['Kim’s shop', 'https://shop.example.com', 'Kim Lee (kim@example.com)', $owner->workspace->name]);
});

it('splits a long list into pages', function () {
    $owner = User::factory()->create();
    Monitor::factory()->for($owner->workspace)->create(['name' => 'Oldest monitor']);
    Monitor::factory()->count(50)->for($owner->workspace)->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin'))->assertDontSee('Oldest monitor');
    $this->get(route('admin', ['monitors' => 2]))->assertSee('Oldest monitor');
});
