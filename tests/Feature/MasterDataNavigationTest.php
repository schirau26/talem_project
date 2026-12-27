<?php

use App\Models\AcademicYear;
use App\Models\FeeSchedule;
use App\Models\ReceivedPaymentMethod;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\User;
use App\Support\AdminNavigation;

it('places master data after finance and before management', function () {
    $keys = collect(AdminNavigation::groups())->pluck('key')->all();

    expect($keys)->toBe(['admissions', 'enrolment', 'finance', 'master-data', 'management']);
});

it('moves school classes and fee schedules into master data', function () {
    $groups = collect(AdminNavigation::groups())->keyBy('key');

    expect(collect($groups['admissions']['items'])->pluck('label')->all())
        ->not->toContain('School classes')
        ->and(collect($groups['finance']['items'])->pluck('label')->all())
        ->not->toContain('Fee schedules')
        ->and(collect($groups['master-data']['items'])->pluck('label')->all())
        ->toBe(['School classes', 'Fee schedules', 'Payment methods', 'Academic years', 'Term dates', 'Teachers', 'School list fees']);
});

it('shows the five archive links in management', function () {
    $groups = collect(AdminNavigation::groups())->keyBy('key');

    expect(collect($groups['management']['items'])->pluck('label')->all())
        ->toBe([
            'Users',
            'Settings',
            'Archived applications',
            'Archived invoices',
            'Archived payments',
            'Archived documents',
            'Archived school lists',
        ]);

    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee(route('admin.archives.applications.index'), false)
        ->assertSee(route('admin.archives.invoices.index'), false)
        ->assertSee(route('admin.archives.payments.index'), false)
        ->assertSee(route('admin.archives.documents.index'), false)
        ->assertSee(route('admin.archives.school-lists.index'), false)
        ->assertSee('Archived applications')
        ->assertSee('Archived invoices')
        ->assertSee('Archived payments')
        ->assertSee('Archived documents')
        ->assertSee('Archived school lists');
});

it('shows the master data sidebar group with its seven links', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSeeInOrder(['Finance', 'Master data', 'Management'])
        ->assertSee(route('admin.school-classes.index'), false)
        ->assertSee(route('admin.fee-schedules.index'), false)
        ->assertSee(route('admin.payment-methods.index'), false)
        ->assertSee(route('admin.academic-years.index'), false)
        ->assertSee(route('admin.term-dates.index'), false)
        ->assertSee(route('admin.teachers.index'), false)
        ->assertSee(route('admin.school-list-fees.index'), false)
        ->assertSee('School classes')
        ->assertSee('Fee schedules')
        ->assertSee('Payment methods')
        ->assertSee('Academic years')
        ->assertSee('Term dates')
        ->assertSee('Teachers')
        ->assertSee('School list fees');
});

it('shows a table on each master data index page', function () {
    $admin = User::factory()->create();
    $schoolClass = SchoolClass::factory()->create(['name' => 'Grade 1']);
    $academicYear = AcademicYear::factory()->create(['name' => '2027']);
    FeeSchedule::factory()->create([
        'academic_year_id' => $academicYear->id,
        'due_day' => 5,
    ]);
    $paymentMethod = ReceivedPaymentMethod::factory()->cash()->create();
    $teacher = Teacher::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
    ]);

    $this->actingAs($admin)
        ->get('/admin/school-classes')
        ->assertOk()
        ->assertSee('ui-table', false)
        ->assertSee($schoolClass->name);

    $this->actingAs($admin)
        ->get('/admin/fee-schedules')
        ->assertOk()
        ->assertSee('ui-table', false)
        ->assertSee('2027');

    $this->actingAs($admin)
        ->get('/admin/payment-methods')
        ->assertOk()
        ->assertSee('ui-table', false)
        ->assertSee($paymentMethod->name);

    $this->actingAs($admin)
        ->get('/admin/academic-years')
        ->assertOk()
        ->assertSee('ui-table', false)
        ->assertSee($academicYear->name);

    $this->actingAs($admin)
        ->get('/admin/teachers')
        ->assertOk()
        ->assertSee('ui-table', false)
        ->assertSee($teacher->surname);

    $this->actingAs($admin)
        ->get('/admin/school-list-fees')
        ->assertOk()
        ->assertSee('ui-table', false)
        ->assertSee('Registration fee');
});
