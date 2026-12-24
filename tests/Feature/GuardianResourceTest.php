<?php

use App\Models\Guardian;
use App\Models\Learner;
use App\Models\User;

it('redirects guests away from the guardians table', function () {
    $this->get('/admin/guardians')
        ->assertRedirect('/admin/login');
});

it('lists guardians for a signed-in admin', function () {
    $admin = User::factory()->create();
    $guardian = Guardian::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
        'id_number' => '90010100001',
        'cell_number' => '0811111111',
    ]);

    $this->actingAs($admin)
        ->get('/admin/guardians')
        ->assertOk()
        ->assertSee($guardian->first_names)
        ->assertSee($guardian->cell_number)
        ->assertDontSee('90010100001');
});

it('does not offer a standalone guardian create page', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/guardians')
        ->assertOk()
        ->assertDontSee('New guardian');

    $this->actingAs($admin)
        ->get('/admin/guardians/create')
        ->assertNotFound();
});

it('does not create a guardian from the guardians page', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/guardians', [
            'first_names' => 'Maria',
            'surname' => 'Shilongo',
            'id_number' => '90010100001',
            'cell_number' => '0813333333',
        ])
        ->assertMethodNotAllowed();

    $this->assertDatabaseMissing('guardians', [
        'cell_number' => '0813333333',
    ]);
});

it('does not delete a guardian who is still linked to a child', function () {
    $admin = User::factory()->create();
    $guardian = Guardian::factory()->create();
    $learner = Learner::factory()->create();
    $learner->guardians()->attach($guardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);

    $this->actingAs($admin)
        ->from('/admin/guardians/'.$guardian->id)
        ->delete('/admin/guardians/'.$guardian->id)
        ->assertRedirect('/admin/guardians/'.$guardian->id)
        ->assertSessionHasErrors(['guardian']);

    $this->assertModelExists($guardian);
});

it('deletes a guardian who has no linked child', function () {
    $admin = User::factory()->create();
    $guardian = Guardian::factory()->create();

    $this->actingAs($admin)
        ->delete('/admin/guardians/'.$guardian->id)
        ->assertRedirect('/admin/guardians');

    $this->assertModelMissing($guardian);
});
