<?php

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('redirects guests away from the teachers table', function () {
    $this->get('/admin/teachers')
        ->assertRedirect('/admin/login');
});

it('lists teachers for a signed-in admin', function () {
    $admin = User::factory()->create();
    $teacher = Teacher::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
        'email' => 'maria@example.com',
    ]);

    $this->actingAs($admin)
        ->get('/admin/teachers')
        ->assertOk()
        ->assertSee($teacher->first_names)
        ->assertSee($teacher->surname)
        ->assertSee($teacher->email)
        ->assertSee('data-row-href="'.route('admin.teachers.show', $teacher).'"', false);
});

it('creates a teacher from the admin form', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/teachers', [
            'first_names' => 'Maria',
            'surname' => 'Shilongo',
            'email' => 'maria@example.com',
            'phone' => '0812345678',
            'id_number' => '80010112345',
            'qualification' => 'Diploma in Education',
            'is_active' => '1',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('teachers', [
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
        'email' => 'maria@example.com',
        'phone' => '0812345678',
        'id_number' => '80010112345',
        'qualification' => 'Diploma in Education',
        'is_active' => true,
    ]);
});

it('updates a teacher from the admin form', function () {
    $admin = User::factory()->create();
    $teacher = Teacher::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
        'email' => 'maria@example.com',
    ]);

    $this->actingAs($admin)
        ->put('/admin/teachers/'.$teacher->id, [
            'first_names' => 'Maria Anna',
            'surname' => 'Shilongo',
            'email' => 'maria.anna@example.com',
            'phone' => '0811111111',
            'id_number' => '80010112345',
            'qualification' => 'Bachelor of Education',
            'is_active' => '0',
        ])
        ->assertRedirect(route('admin.teachers.show', $teacher));

    $this->assertDatabaseHas('teachers', [
        'id' => $teacher->id,
        'first_names' => 'Maria Anna',
        'email' => 'maria.anna@example.com',
        'phone' => '0811111111',
        'id_number' => '80010112345',
        'qualification' => 'Bachelor of Education',
        'is_active' => false,
    ]);
});

it('rejects a duplicate teacher email', function () {
    $admin = User::factory()->create();
    Teacher::factory()->create(['email' => 'maria@example.com']);

    $this->actingAs($admin)
        ->from('/admin/teachers/create')
        ->post('/admin/teachers', [
            'first_names' => 'Anna',
            'surname' => 'Amutenya',
            'email' => 'maria@example.com',
            'is_active' => '1',
        ])
        ->assertRedirect('/admin/teachers/create')
        ->assertSessionHasErrors(['email']);
});

it('finds a teacher by ID number', function () {
    $admin = User::factory()->create();
    $maria = Teacher::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
        'id_number' => '80010112345',
    ]);
    Teacher::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Amutenya',
        'id_number' => '90020254321',
    ]);

    $this->actingAs($admin)
        ->get('/admin/teachers?search=80010112345')
        ->assertOk()
        ->assertSee($maria->first_names)
        ->assertSee($maria->surname)
        ->assertDontSee('Anna')
        ->assertDontSee('Amutenya');
});

it('rejects a duplicate teacher ID number', function () {
    $admin = User::factory()->create();
    Teacher::factory()->create(['id_number' => '80010112345']);

    $this->actingAs($admin)
        ->from('/admin/teachers/create')
        ->post('/admin/teachers', [
            'first_names' => 'Anna',
            'surname' => 'Amutenya',
            'id_number' => '80010112345',
            'is_active' => '1',
        ])
        ->assertRedirect('/admin/teachers/create')
        ->assertSessionHasErrors(['id_number']);
});

it('shows the teacher profile as a card', function () {
    $admin = User::factory()->create();
    $teacher = Teacher::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
        'id_number' => '80010112345',
        'qualification' => 'Diploma in Education',
    ]);

    $this->actingAs($admin)
        ->get('/admin/teachers/'.$teacher->id)
        ->assertOk()
        ->assertSee('ui-card', false)
        ->assertSee('Profile picture')
        ->assertSee('80010112345')
        ->assertSee('Diploma in Education')
        ->assertSee('No profile photo uploaded')
        ->assertSee('No classes assigned for the current academic year.');
});

it('stores a teacher profile picture and documents from the create form', function () {
    Storage::fake('local');

    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/teachers', [
            'first_names' => 'Maria',
            'surname' => 'Shilongo',
            'is_active' => '1',
            'profile_photo' => UploadedFile::fake()->image('maria.jpg'),
            'id_document' => UploadedFile::fake()->create('id.pdf', 20, 'application/pdf'),
            'qualification_document' => UploadedFile::fake()->image('qualification.png'),
        ])
        ->assertRedirect();

    $teacher = Teacher::query()->first();

    expect($teacher)->not->toBeNull()
        ->and($teacher->profile_photo_path)->not->toBeNull()
        ->and($teacher->id_document_path)->not->toBeNull()
        ->and($teacher->qualification_document_path)->not->toBeNull();

    Storage::disk('local')->assertExists($teacher->profile_photo_path);
    Storage::disk('local')->assertExists($teacher->id_document_path);
    Storage::disk('local')->assertExists($teacher->qualification_document_path);

    $this->actingAs($admin)
        ->get('/admin/teachers/'.$teacher->id)
        ->assertOk()
        ->assertSee(route('admin.teachers.profile-photo', $teacher), false)
        ->assertSee('Download ID document')
        ->assertSee('Download qualification document')
        ->assertDontSee('No profile photo uploaded');
});

it('rejects a teacher profile picture that is not an image', function () {
    Storage::fake('local');

    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->from('/admin/teachers/create')
        ->post('/admin/teachers', [
            'first_names' => 'Maria',
            'surname' => 'Shilongo',
            'is_active' => '1',
            'profile_photo' => UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
        ])
        ->assertRedirect('/admin/teachers/create')
        ->assertSessionHasErrors([
            'profile_photo' => 'The profile picture must be a JPG, PNG, or WebP image.',
        ]);

    expect(Teacher::query()->count())->toBe(0);
    Storage::disk('local')->assertEmpty();
});

it('rejects a teacher ID document that is not a PDF or image', function () {
    Storage::fake('local');

    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->from('/admin/teachers/create')
        ->post('/admin/teachers', [
            'first_names' => 'Maria',
            'surname' => 'Shilongo',
            'is_active' => '1',
            'id_document' => UploadedFile::fake()->create('notes.txt', 20, 'text/plain'),
        ])
        ->assertRedirect('/admin/teachers/create')
        ->assertSessionHasErrors([
            'id_document' => 'The ID document must be a PDF, JPG, PNG, or WebP file.',
        ]);

    expect(Teacher::query()->count())->toBe(0);
});

it('lets a signed-in admin view a stored teacher profile photo', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $path = 'teachers/1/profile.jpg';
    Storage::disk('local')->put($path, 'profile-photo');

    $teacher = Teacher::factory()->create([
        'profile_photo_path' => $path,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.teachers.profile-photo', $teacher))
        ->assertOk();
});

it('returns 404 when a teacher has no profile photo', function () {
    $admin = User::factory()->create();
    $teacher = Teacher::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.teachers.profile-photo', $teacher))
        ->assertNotFound();
});

it('redirects guests away from teacher file downloads', function () {
    $teacher = Teacher::factory()->create();

    $this->get(route('admin.teachers.profile-photo', $teacher))
        ->assertRedirect('/admin/login');

    $this->get(route('admin.teachers.documents.id', $teacher))
        ->assertRedirect('/admin/login');

    $this->get(route('admin.teachers.documents.qualification', $teacher))
        ->assertRedirect('/admin/login');
});

it('returns 404 when a teacher has no ID document', function () {
    $admin = User::factory()->create();
    $teacher = Teacher::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.teachers.documents.id', $teacher))
        ->assertNotFound();
});

it('returns 404 when a teacher has no qualification document', function () {
    $admin = User::factory()->create();
    $teacher = Teacher::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.teachers.documents.qualification', $teacher))
        ->assertNotFound();
});
