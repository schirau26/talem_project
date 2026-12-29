<?php

use App\Models\User;

it('redirects guests from the admin dashboard to the login page', function () {
    $this->get('/admin')
        ->assertRedirect('/admin/login');
});

it('renders the admin login page', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('Sign in');
});

it('lets a signed-in user open the admin dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Dashboard')
        ->assertSee('images/heroes/dashboard-1.jpg', false)
        ->assertSee('images/heroes/dashboard-2.jpg', false)
        ->assertSee('images/heroes/dashboard-3.jpg', false)
        ->assertSee('Collected this month')
        ->assertSee('Incomplete school lists')
        ->assertSee('Learners with arrears')
        ->assertSee('Payments this month')
        ->assertDontSee('Admission forms captured')
        ->assertDontSee('Saved applications')
        ->assertDontSee('Unpaid or partial bills');
});

it('signs a user in with a valid email and password', function () {
    $user = User::factory()->create([
        'email' => 'admin@talem.test',
    ]);

    $this->post('/admin/login', [
        'email' => 'admin@talem.test',
        'password' => 'password',
    ])->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
});
