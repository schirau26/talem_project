<?php

use App\Models\AcademicYear;
use App\Models\TermDate;
use App\Models\User;

it('redirects guests away from the term dates table', function () {
    $this->get('/admin/term-dates')
        ->assertRedirect('/admin/login');
});

it('lists term dates for a signed-in admin', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create(['name' => '2027']);
    $termDate = TermDate::factory()->create([
        'academic_year_id' => $academicYear->id,
        'name' => 'Term 1',
    ]);

    $this->actingAs($admin)
        ->get('/admin/term-dates')
        ->assertOk()
        ->assertSee('Term 1')
        ->assertSee('2027')
        ->assertSee('data-row-href="'.route('admin.term-dates.show', $termDate).'"', false);
});

it('creates term dates from the admin form', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create(['name' => '2027']);

    $this->actingAs($admin)
        ->post('/admin/term-dates', [
            'academic_year_id' => $academicYear->id,
            'name' => 'Term 1',
            'starts_on' => '2027-01-13',
            'ends_on' => '2027-04-28',
        ])
        ->assertRedirect();

    $termDate = TermDate::query()->where('name', 'Term 1')->first();

    expect($termDate)->not->toBeNull()
        ->and($termDate->academic_year_id)->toBe($academicYear->id)
        ->and($termDate->starts_on?->toDateString())->toBe('2027-01-13')
        ->and($termDate->ends_on?->toDateString())->toBe('2027-04-28');
});

it('updates term dates from the admin form', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create(['name' => '2027']);
    $termDate = TermDate::factory()->create([
        'academic_year_id' => $academicYear->id,
        'name' => 'Term 1',
        'starts_on' => '2027-01-13',
        'ends_on' => '2027-04-28',
    ]);

    $this->actingAs($admin)
        ->put('/admin/term-dates/'.$termDate->id, [
            'academic_year_id' => $academicYear->id,
            'name' => 'Term 1 revised',
            'starts_on' => '2027-01-14',
            'ends_on' => '2027-04-29',
        ])
        ->assertRedirect(route('admin.term-dates.show', $termDate));

    $termDate->refresh();

    expect($termDate->name)->toBe('Term 1 revised')
        ->and($termDate->starts_on?->toDateString())->toBe('2027-01-14')
        ->and($termDate->ends_on?->toDateString())->toBe('2027-04-29');
});

it('deletes term dates', function () {
    $admin = User::factory()->create();
    $termDate = TermDate::factory()->create(['name' => 'Term 1']);

    $this->actingAs($admin)
        ->delete('/admin/term-dates/'.$termDate->id)
        ->assertRedirect(route('admin.term-dates.index'));

    $this->assertModelMissing($termDate);
});

it('rejects term dates that end before they start', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->create(['name' => '2027']);

    $this->actingAs($admin)
        ->from('/admin/term-dates/create')
        ->post('/admin/term-dates', [
            'academic_year_id' => $academicYear->id,
            'name' => 'Term 1',
            'starts_on' => '2027-04-28',
            'ends_on' => '2027-01-13',
        ])
        ->assertRedirect('/admin/term-dates/create')
        ->assertSessionHasErrors(['ends_on']);
});
