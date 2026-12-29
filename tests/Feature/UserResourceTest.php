<?php

use App\Models\User;

it('redirects guests away from the users table', function () {
    $this->get('/admin/users')
        ->assertRedirect('/admin/login');
});

it('lists users for a signed-in admin', function () {
    $admin = User::factory()->create();
    $user = User::factory()->create([
        'name' => 'Salem Admin',
        'email' => 'salem@example.com',
    ]);

    $this->actingAs($admin)
        ->get('/admin/users')
        ->assertOk()
        ->assertSee($user->name)
        ->assertSee($user->email)
        ->assertSee('data-row-href="'.route('admin.users.show', $user).'"', false);
});

it('creates a user from the admin form', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/users', [
            'name' => 'Salem Admin',
            'email' => 'salem@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('users', [
        'name' => 'Salem Admin',
        'email' => 'salem@example.com',
    ]);
});

it('rejects a user form with a missing name', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->from('/admin/users/create')
        ->post('/admin/users', [
            'name' => null,
            'email' => 'salem@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->assertRedirect('/admin/users/create')
        ->assertSessionHasErrors(['name']);

    $this->assertDatabaseMissing('users', [
        'email' => 'salem@example.com',
    ]);
});

it('prevents a user from deleting their own account', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->delete('/admin/users/'.$admin->id)
        ->assertForbidden();

    $this->assertModelExists($admin);
});
