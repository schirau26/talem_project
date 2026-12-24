<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('allows a signed-in user to view the users list', function () {
    $admin = User::factory()->create();

    expect($admin->can('viewAny', User::class))->toBeTrue();
});

it('allows a signed-in user to view another user', function () {
    $admin = User::factory()->create();
    $otherUser = User::factory()->create();

    expect($admin->can('view', $otherUser))->toBeTrue();
});

it('allows a signed-in user to create users', function () {
    $admin = User::factory()->create();

    expect($admin->can('create', User::class))->toBeTrue();
});

it('allows a signed-in user to update another user', function () {
    $admin = User::factory()->create();
    $otherUser = User::factory()->create();

    expect($admin->can('update', $otherUser))->toBeTrue();
});

it('allows a signed-in user to delete another user', function () {
    $admin = User::factory()->create();
    $otherUser = User::factory()->create();

    expect($admin->can('delete', $otherUser))->toBeTrue();
});

it('prevents a user from deleting their own account', function () {
    $admin = User::factory()->create();

    expect($admin->can('delete', $admin))->toBeFalse();
});
