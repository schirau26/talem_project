<?php

use App\Models\SchoolClass;
use App\Models\User;
use Database\Seeders\SchoolClassSeeder;

it('redirects guests away from the school classes table', function () {
    $this->get('/admin/school-classes')
        ->assertRedirect('/admin/login');
});

it('lists school classes for a signed-in admin', function () {
    $admin = User::factory()->create();
    $schoolClass = SchoolClass::factory()->create([
        'name' => 'Pre-Primary',
    ]);

    $this->actingAs($admin)
        ->get('/admin/school-classes')
        ->assertOk()
        ->assertSee($schoolClass->name)
        ->assertSee('data-row-href="'.route('admin.school-classes.show', $schoolClass).'"', false)
        ->assertDontSee('Nursery class');
});

it('creates a school class from the admin form', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/school-classes', [
            'name' => 'Early Childhood Development (ECD)',
            'sort_order' => 2,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('school_classes', [
        'name' => 'Early Childhood Development (ECD)',
        'sort_order' => 2,
    ]);
});

it('does not show a nursery flag on the school class form', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/school-classes/create')
        ->assertOk()
        ->assertSee('Sort order')
        ->assertDontSee('Nursery class');
});

it('seeds nursery, ecd, and pre-primary classes', function () {
    SchoolClass::factory()->create(['name' => 'Grade 1']);

    $this->seed(SchoolClassSeeder::class);

    $this->assertDatabaseHas('school_classes', [
        'name' => 'Nursery',
        'sort_order' => 1,
    ]);
    $this->assertDatabaseHas('school_classes', [
        'name' => 'Early Childhood Development (ECD)',
        'sort_order' => 2,
    ]);
    $this->assertDatabaseHas('school_classes', [
        'name' => 'Pre-Primary',
        'sort_order' => 3,
    ]);
    $this->assertDatabaseMissing('school_classes', [
        'name' => 'Grade 1',
    ]);
});

it('sorts the school classes table by name', function (string $direction, array $order) {
    $admin = User::factory()->create();
    SchoolClass::factory()->create(['name' => 'Zebra class', 'sort_order' => 2]);
    SchoolClass::factory()->create(['name' => 'Alpha class', 'sort_order' => 1]);

    $this->actingAs($admin)
        ->get('/admin/school-classes?sort=name&direction='.$direction)
        ->assertOk()
        ->assertSeeInOrder($order);
})->with([
    'ascending' => ['asc', ['Alpha class', 'Zebra class']],
    'descending' => ['desc', ['Zebra class', 'Alpha class']],
]);

it('ignores an unknown school classes table sort column', function () {
    $admin = User::factory()->create();
    SchoolClass::factory()->create(['name' => 'Second class', 'sort_order' => 2]);
    SchoolClass::factory()->create(['name' => 'First class', 'sort_order' => 1]);

    $this->actingAs($admin)
        ->get('/admin/school-classes?sort=id&direction=desc')
        ->assertOk()
        ->assertSeeInOrder(['First class', 'Second class']);
});
