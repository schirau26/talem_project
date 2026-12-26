<?php

use App\Models\Learner;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('shows an error popup with a progress bar when a profile photo is too large', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $learner = Learner::factory()->create();

    $this->actingAs($admin)
        ->from('/admin/learners/'.$learner->id.'/edit')
        ->followingRedirects()
        ->put('/admin/learners/'.$learner->id, [
            'first_names' => $learner->first_names,
            'surname' => $learner->surname,
            'date_of_birth' => $learner->date_of_birth->toDateString(),
            'gender' => $learner->gender->value,
            'nationality' => $learner->nationality,
            'home_language' => $learner->home_language,
            'passport_photo' => UploadedFile::fake()->image('passport.jpg')->size(2049),
        ])
        ->assertOk()
        ->assertSee('The profile photo must be 2 MB or smaller.')
        ->assertSee('data-error-popup-open', false)
        ->assertSee('data-error-popup-bar', false);
});

it('redirects back with an error when the uploaded post is too large', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();

    $this->actingAs($admin)
        ->from('/admin/learners/'.$learner->id.'/edit')
        ->withServerVariables(['CONTENT_LENGTH' => 3_000_000])
        ->put('/admin/learners/'.$learner->id, [
            'first_names' => $learner->first_names,
            'surname' => $learner->surname,
            'date_of_birth' => $learner->date_of_birth->toDateString(),
            'gender' => $learner->gender->value,
            'nationality' => $learner->nationality,
            'home_language' => $learner->home_language,
        ])
        ->assertRedirect('/admin/learners/'.$learner->id.'/edit')
        ->assertSessionHas('error', 'The upload is too large. Please choose a smaller file and try again.');
});

it('shows the too-large upload message in the error popup', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();

    $this->actingAs($admin)
        ->withSession(['error' => 'The upload is too large. Please choose a smaller file and try again.'])
        ->get('/admin/learners/'.$learner->id.'/edit')
        ->assertOk()
        ->assertSee('The upload is too large. Please choose a smaller file and try again.')
        ->assertSee('data-error-popup-open', false)
        ->assertSee('data-error-popup-bar', false);
});

it('hides the error popup when a page has no errors', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertDontSee('data-error-popup-open', false);
});

it('shows an error popup on the login page when sign-in fails', function () {
    $this->from('/admin/login')
        ->followingRedirects()
        ->post('/admin/login', [
            'email' => 'missing@talem.test',
            'password' => 'wrong-password',
        ])
        ->assertOk()
        ->assertSee('These credentials do not match our records.')
        ->assertSee('data-error-popup-open', false);
});
