<?php

use App\Models\AcademicYear;
use App\Models\FeeSchedule;
use App\Models\User;

it('redirects guests away from the academic years table', function () {
    $this->get('/admin/academic-years')
        ->assertRedirect('/admin/login');
});

it('lists academic years from the existing academic years table', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create(['name' => '2027']);

    $this->actingAs($admin)
        ->get('/admin/academic-years')
        ->assertOk()
        ->assertSee($academicYear->name)
        ->assertSee('data-row-href="'.route('admin.academic-years.show', $academicYear).'"', false);
});

it('creates an academic year from the admin form', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/academic-years', [
            'name' => '2028',
            'starts_on' => '2028-01-01',
            'ends_on' => '2028-12-31',
            'is_current' => '0',
        ])
        ->assertRedirect();

    $academicYear = AcademicYear::query()->where('name', '2028')->first();

    expect($academicYear)->not->toBeNull()
        ->and($academicYear->starts_on?->toDateString())->toBe('2028-01-01')
        ->and($academicYear->ends_on?->toDateString())->toBe('2028-12-31')
        ->and($academicYear->is_current)->toBeFalse();
});

it('updates an academic year from the admin form', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);

    $this->actingAs($admin)
        ->put('/admin/academic-years/'.$academicYear->id, [
            'name' => '2027 Intake',
            'starts_on' => '2027-01-15',
            'ends_on' => '2027-12-15',
            'is_current' => '0',
        ])
        ->assertRedirect(route('admin.academic-years.show', $academicYear));

    $academicYear->refresh();

    expect($academicYear->name)->toBe('2027 Intake')
        ->and($academicYear->starts_on?->toDateString())->toBe('2027-01-15')
        ->and($academicYear->ends_on?->toDateString())->toBe('2027-12-15');
});

it('keeps only one academic year current', function () {
    $admin = User::factory()->create();
    $currentYear = AcademicYear::factory()->current()->create(['name' => '2026']);

    $this->actingAs($admin)
        ->post('/admin/academic-years', [
            'name' => '2027',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-12-31',
            'is_current' => '1',
        ])
        ->assertRedirect();

    expect($currentYear->fresh()->is_current)->toBeFalse()
        ->and(AcademicYear::query()->where('name', '2027')->value('is_current'))->toBeTrue()
        ->and(AcademicYear::query()->where('is_current', true)->count())->toBe(1);
});

it('rejects a duplicate academic year name', function () {
    $admin = User::factory()->create();
    AcademicYear::factory()->create(['name' => '2027']);

    $this->actingAs($admin)
        ->from('/admin/academic-years/create')
        ->post('/admin/academic-years', [
            'name' => '2027',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-12-31',
            'is_current' => '0',
        ])
        ->assertRedirect('/admin/academic-years/create')
        ->assertSessionHasErrors(['name']);
});

it('deletes an unused academic year', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create(['name' => '2028']);

    $this->actingAs($admin)
        ->delete('/admin/academic-years/'.$academicYear->id)
        ->assertRedirect(route('admin.academic-years.index'));

    $this->assertModelMissing($academicYear);
});

it('blocks deleting an academic year that a fee schedule still uses', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create(['name' => '2027']);
    FeeSchedule::factory()->create([
        'academic_year_id' => $academicYear->id,
    ]);

    $this->actingAs($admin)
        ->from('/admin/academic-years/'.$academicYear->id)
        ->delete('/admin/academic-years/'.$academicYear->id)
        ->assertRedirect('/admin/academic-years/'.$academicYear->id)
        ->assertSessionHasErrors([
            'academic_year' => 'This academic year cannot be deleted while applications, invoices, fee schedules, enrolment items, teacher assignments, or term dates still use it.',
        ]);

    $this->assertModelExists($academicYear);
});
