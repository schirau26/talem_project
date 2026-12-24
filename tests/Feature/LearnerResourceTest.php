<?php

use App\Enums\Gender;
use App\Models\Learner;
use App\Models\User;

it('redirects guests away from the learners table', function () {
    $this->get('/admin/learners')
        ->assertRedirect('/admin/login');
});

it('lists learners for a signed-in admin', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Johannes',
        'surname' => 'Amutenya',
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners')
        ->assertOk()
        ->assertSee($learner->first_names)
        ->assertSee($learner->surname);
});

it('does not offer a standalone learner create page', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/learners')
        ->assertOk()
        ->assertDontSee('New learner');

    $this->actingAs($admin)
        ->get('/admin/learners/create')
        ->assertNotFound();
});

it('does not create a learner from the learners page', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/learners', [
            'first_names' => 'Johannes',
            'surname' => 'Amutenya',
            'date_of_birth' => '2019-05-20',
            'gender' => Gender::Male->value,
            'nationality' => 'Namibian',
            'home_language' => 'Oshiwambo',
        ])
        ->assertMethodNotAllowed();

    $this->assertDatabaseMissing('learners', [
        'first_names' => 'Johannes',
        'surname' => 'Amutenya',
    ]);
});

it('reminds staff to delete the application instead of deleting a learner', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Johannes',
        'surname' => 'Amutenya',
    ]);

    $this->actingAs($admin)
        ->from('/admin/learners/'.$learner->id)
        ->delete('/admin/learners/'.$learner->id)
        ->assertRedirect('/admin/learners/'.$learner->id)
        ->assertSessionHasErrors(['learner' => 'Delete the application to remove this child.']);

    $this->assertModelExists($learner);
});
