<?php

use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('allows a signed-in user to view the applications list', function () {
    $admin = User::factory()->create();

    expect($admin->can('viewAny', Application::class))->toBeTrue();
});

it('allows a signed-in user to create applications', function () {
    $admin = User::factory()->create();

    expect($admin->can('create', Application::class))->toBeTrue();
});

it('allows a signed-in user to update an application', function () {
    $admin = User::factory()->create();
    $application = Application::factory()->create();

    expect($admin->can('update', $application))->toBeTrue();
});
