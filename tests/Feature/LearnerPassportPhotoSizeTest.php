<?php

use App\Models\Learner;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('rejects a profile photo larger than 2 MB and keeps the learner unchanged', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $learner = Learner::factory()->create();
    $photo = UploadedFile::fake()->image('passport.jpg')->size(2049);

    $this->actingAs($admin)
        ->from('/admin/learners/'.$learner->id.'/edit')
        ->put('/admin/learners/'.$learner->id, [
            'first_names' => $learner->first_names,
            'surname' => $learner->surname,
            'date_of_birth' => $learner->date_of_birth->toDateString(),
            'gender' => $learner->gender->value,
            'nationality' => $learner->nationality,
            'home_language' => $learner->home_language,
            'passport_photo' => $photo,
        ])
        ->assertRedirect('/admin/learners/'.$learner->id.'/edit')
        ->assertSessionHasErrors([
            'passport_photo' => 'The profile photo must be 2 MB or smaller.',
        ]);

    expect($learner->fresh()->passport_photo_path)->toBeNull();
    Storage::disk('local')->assertEmpty();
});
