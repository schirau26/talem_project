<?php

use App\Enums\Gender;
use App\Models\Learner;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * @return array<string, mixed>
 */
function learnerUpdatePayload(Learner $learner, array $overrides = []): array
{
    return [
        'first_names' => $learner->first_names,
        'surname' => $learner->surname,
        'date_of_birth' => $learner->date_of_birth->toDateString(),
        'gender' => $learner->gender->value,
        'nationality' => $learner->nationality,
        'home_language' => $learner->home_language,
        ...$overrides,
    ];
}

it('shows a classic empty profile placeholder when a learner has no passport photo', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);

    $this->actingAs($admin)
        ->get('/admin/learners/'.$learner->id)
        ->assertOk()
        ->assertSee('Profile photo')
        ->assertSee('No profile photo uploaded')
        ->assertDontSee(route('admin.learners.passport-photo', $learner), false);
});

it('shows the passport photo on the learner page after one is uploaded', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'gender' => Gender::Female,
    ]);
    $photo = UploadedFile::fake()->image('passport.jpg');

    $this->actingAs($admin)
        ->put('/admin/learners/'.$learner->id, learnerUpdatePayload($learner, [
            'passport_photo' => $photo,
        ]))
        ->assertRedirect(route('admin.learners.show', $learner));

    $learner->refresh();

    expect($learner->passport_photo_path)->not->toBeNull();
    Storage::disk('local')->assertExists($learner->passport_photo_path);

    $this->actingAs($admin)
        ->get('/admin/learners/'.$learner->id)
        ->assertOk()
        ->assertSee(route('admin.learners.passport-photo', $learner), false)
        ->assertDontSee('No profile photo uploaded');
});

it('lets staff upload a passport photo from the learner edit page', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/learners/'.$learner->id.'/edit')
        ->assertOk()
        ->assertSee('Profile photo')
        ->assertSee('name="passport_photo"', false)
        ->assertSee('enctype="multipart/form-data"', false);
});

it('keeps the current passport photo when the learner is saved without a new file', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $path = 'learners/1/existing-photo.jpg';
    Storage::disk('local')->put($path, 'existing-photo');

    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'passport_photo_path' => $path,
        'gender' => Gender::Female,
    ]);

    $this->actingAs($admin)
        ->put('/admin/learners/'.$learner->id, learnerUpdatePayload($learner, [
            'first_names' => 'Annabelle',
        ]))
        ->assertRedirect(route('admin.learners.show', $learner));

    $learner->refresh();

    expect($learner->first_names)->toBe('Annabelle')
        ->and($learner->passport_photo_path)->toBe($path);

    Storage::disk('local')->assertExists($path);
});

it('replaces an existing passport photo when a new file is uploaded', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $originalPath = 'learners/1/original-photo.jpg';
    Storage::disk('local')->put($originalPath, 'original-photo');

    $learner = Learner::factory()->create([
        'passport_photo_path' => $originalPath,
        'gender' => Gender::Female,
    ]);

    $this->actingAs($admin)
        ->put('/admin/learners/'.$learner->id, learnerUpdatePayload($learner, [
            'passport_photo' => UploadedFile::fake()->image('replacement.png'),
        ]))
        ->assertRedirect(route('admin.learners.show', $learner));

    $learner->refresh();

    expect($learner->passport_photo_path)->not->toBe($originalPath);

    Storage::disk('local')->assertMissing($originalPath);
    Storage::disk('local')->assertExists($learner->passport_photo_path);
});

it('rejects a passport photo that is not an image', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $learner = Learner::factory()->create([
        'gender' => Gender::Female,
    ]);

    $this->actingAs($admin)
        ->from('/admin/learners/'.$learner->id.'/edit')
        ->put('/admin/learners/'.$learner->id, learnerUpdatePayload($learner, [
            'passport_photo' => UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
        ]))
        ->assertRedirect('/admin/learners/'.$learner->id.'/edit')
        ->assertSessionHasErrors([
            'passport_photo' => 'The profile photo must be a JPG, PNG, or WebP image.',
        ]);

    expect($learner->fresh()->passport_photo_path)->toBeNull();
    Storage::disk('local')->assertEmpty();
});

it('lets a signed-in admin view a stored passport photo', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $path = 'learners/1/passport.jpg';
    Storage::disk('local')->put($path, 'passport-photo');

    $learner = Learner::factory()->create([
        'passport_photo_path' => $path,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.learners.passport-photo', $learner))
        ->assertOk()
        ->assertHeaderContains('content-disposition', 'inline');
});

it('returns not found when a learner has no passport photo to display', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.learners.passport-photo', $learner))
        ->assertNotFound();
});

it('redirects guests away from a learner passport photo', function () {
    $learner = Learner::factory()->create();

    $this->get(route('admin.learners.passport-photo', $learner))
        ->assertRedirect('/admin/login');
});
