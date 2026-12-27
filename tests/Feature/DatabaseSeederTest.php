<?php

use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\EnrolmentItem;
use App\Models\FinancialAgreement;
use App\Models\Invoice;
use App\Models\LearnerEnrolmentItem;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\TermDate;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;

it('seeds remaining master data and removes sample records', function () {
    Storage::fake('local');

    $academicYear = AcademicYear::factory()->current()->create(['name' => '2027']);
    $schoolClass = SchoolClass::factory()->nursery()->create();
    SchoolClass::factory()->ecd()->create();
    $teacher = Teacher::factory()->create([
        'profile_photo_path' => 'teachers/2/photo.jpg',
        'id_document_path' => 'teachers/2/id.pdf',
    ]);
    $academicYear->teachers()->attach($teacher->id, [
        'school_class_id' => $schoolClass->id,
    ]);
    TermDate::factory()->create(['academic_year_id' => $academicYear->id]);
    $enrolmentItem = EnrolmentItem::factory()->create(['name' => 'School shirt']);
    $application = Application::factory()->create([
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
        'application_form_path' => 'applications/61/form.pdf',
        'financial_agreement_path' => 'applications/61/agreement.pdf',
    ]);
    $application->learner->update(['passport_photo_path' => 'learners/61/photo.jpg']);
    FinancialAgreement::factory()->create(['application_id' => $application->id]);
    $invoice = Invoice::factory()->create([
        'learner_id' => $application->learner_id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
    ]);
    $payment = Payment::factory()->create([
        'learner_id' => $application->learner_id,
        'receipt_path' => 'payments/1/receipt.pdf',
    ]);
    PaymentAllocation::factory()->create([
        'payment_id' => $payment->id,
        'invoice_id' => $invoice->id,
    ]);
    LearnerEnrolmentItem::factory()->create([
        'learner_id' => $application->learner_id,
        'application_id' => $application->id,
        'academic_year_id' => $academicYear->id,
        'enrolment_item_id' => $enrolmentItem->id,
    ]);

    Storage::disk('local')->put('applications/61/form.pdf', 'form');
    Storage::disk('local')->put('applications/61/agreement.pdf', 'agreement');
    Storage::disk('local')->put('learners/61/photo.jpg', 'photo');
    Storage::disk('local')->put('payments/1/receipt.pdf', 'receipt');
    Storage::disk('local')->put('teachers/2/photo.jpg', 'photo');
    Storage::disk('local')->put('teachers/2/id.pdf', 'id');

    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('applications', 0);
    $this->assertDatabaseCount('learners', 0);
    $this->assertDatabaseCount('guardians', 0);
    $this->assertDatabaseCount('financial_agreements', 0);
    $this->assertDatabaseCount('invoices', 0);
    $this->assertDatabaseCount('payments', 0);
    $this->assertDatabaseCount('payment_allocations', 0);
    $this->assertDatabaseCount('learner_enrolment_items', 0);
    $this->assertDatabaseCount('teachers', 0);
    $this->assertDatabaseCount('academic_year_school_class_teacher', 0);
    $this->assertDatabaseCount('term_dates', 0);
    $this->assertDatabaseCount('enrolment_items', 9);
    $this->assertDatabaseHas('enrolment_items', [
        'code' => 'term_1_pine_gel',
        'name' => 'Term 1 Pine Gel',
        'description' => null,
        'school_class_id' => null,
        'is_active' => true,
    ]);
    $this->assertDatabaseHas('enrolment_items', ['name' => 'Term 1 Dishwash']);
    $this->assertDatabaseHas('enrolment_items', ['name' => 'Term 1 Toilet Paper 6']);
    $this->assertDatabaseHas('enrolment_items', ['name' => 'Term 2 Pine Gel']);
    $this->assertDatabaseHas('enrolment_items', ['name' => 'Term 3 Toilet Paper 6']);
    $this->assertDatabaseMissing('enrolment_items', ['name' => 'School shirt']);
    $this->assertDatabaseMissing('enrolment_items', ['name' => 'Term 1 toiletries']);

    $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
    $this->assertDatabaseHas('academic_years', ['name' => '2026']);
    $this->assertDatabaseHas('academic_years', ['name' => '2027', 'is_current' => true]);
    $this->assertDatabaseHas('school_classes', ['name' => 'Nursery']);
    $this->assertDatabaseHas('school_classes', ['name' => 'Early Childhood Development (ECD) 1']);
    $this->assertDatabaseHas('school_classes', ['name' => 'Early Childhood Development (ECD) 2']);
    $this->assertDatabaseHas('school_classes', ['name' => 'Pre-Primary']);
    $this->assertDatabaseMissing('school_classes', ['name' => 'Early Childhood Development (ECD)']);
    $this->assertDatabaseCount('school_classes', 4);
    $this->assertDatabaseHas('payment_methods', [
        'name' => 'Cash',
        'requires_reference' => false,
        'is_active' => true,
        'sort_order' => 1,
    ]);
    $this->assertDatabaseHas('payment_methods', [
        'name' => 'EFT',
        'requires_reference' => true,
        'is_active' => true,
        'sort_order' => 2,
    ]);
    $this->assertDatabaseHas('payment_methods', [
        'name' => 'Card',
        'requires_reference' => true,
        'is_active' => true,
        'sort_order' => 3,
    ]);
    $this->assertDatabaseHas('payment_methods', [
        'name' => 'Ewallet',
        'requires_reference' => false,
        'is_active' => true,
        'sort_order' => 4,
    ]);
    $this->assertDatabaseHas('school_list_fees', ['code' => 'registration_fee']);
    $this->assertDatabaseCount('school_list_fees', 6);
    $this->assertDatabaseHas('fee_schedules', [
        'academic_year_id' => $academicYear->id,
        'due_day' => 5,
    ]);
    $this->assertDatabaseHas('fee_schedules', [
        'academic_year_id' => AcademicYear::query()->where('name', '2026')->value('id'),
        'due_day' => 5,
    ]);
    $this->assertDatabaseHas('fee_schedules', [
        'academic_year_id' => AcademicYear::query()->where('name', '2027')->value('id'),
        'due_day' => 5,
    ]);

    Storage::disk('local')->assertMissing('applications/61/form.pdf');
    Storage::disk('local')->assertMissing('applications/61/agreement.pdf');
    Storage::disk('local')->assertMissing('learners/61/photo.jpg');
    Storage::disk('local')->assertMissing('payments/1/receipt.pdf');
    Storage::disk('local')->assertMissing('teachers/2/photo.jpg');
    Storage::disk('local')->assertMissing('teachers/2/id.pdf');
});

it('keeps an extra academic year such as 2027 when seeding', function () {
    Storage::fake('local');

    AcademicYear::factory()->current()->create(['name' => '2027']);

    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseHas('academic_years', ['name' => '2026', 'is_current' => false]);
    $this->assertDatabaseHas('academic_years', ['name' => '2027', 'is_current' => true]);
    $this->assertDatabaseCount('academic_years', 2);
});

it('seeds 2027 when it is missing and adds its fee schedule', function () {
    Storage::fake('local');

    AcademicYear::factory()->current()->create(['name' => '2026']);

    $this->seed(DatabaseSeeder::class);

    $year2027 = AcademicYear::query()->where('name', '2027')->first();

    $this->assertDatabaseHas('academic_years', ['name' => '2026', 'is_current' => true]);
    $this->assertDatabaseHas('academic_years', ['name' => '2027', 'is_current' => false]);
    $this->assertDatabaseHas('fee_schedules', [
        'academic_year_id' => AcademicYear::query()->where('name', '2026')->value('id'),
        'due_day' => 5,
    ]);
    $this->assertDatabaseHas('fee_schedules', [
        'academic_year_id' => $year2027?->id,
        'due_day' => 5,
    ]);
});
