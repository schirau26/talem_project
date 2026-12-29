<?php

use App\Enums\Gender;
use App\Enums\LearnerEnrolmentItemStatus;
use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\LearnerEnrolmentItem;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\User;
use Database\Seeders\EnrolmentItemSeeder;
use Illuminate\Support\Facades\Storage;

/**
 * @return array{admin: User, learner: Learner, archivedApplication: Application, liveApplication: Application, archivedInvoice: Invoice, liveInvoice: Invoice, archivedPayment: Payment, schoolListItem: LearnerEnrolmentItem}
 */
function archivedLearnerHistory(): array
{
    test()->seed(EnrolmentItemSeeder::class);
    seedReceivedPaymentMethods();
    Storage::fake('local');

    $admin = User::factory()->create();
    $firstYear = AcademicYear::factory()->create([
        'name' => '2026',
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-12-31',
    ]);
    $nextYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->nursery()->create();

    test()->actingAs($admin)
        ->post('/admin/applications', [
            'learner' => [
                'first_names' => 'Anna',
                'surname' => 'Shilongo',
                'date_of_birth' => '2022-03-12',
                'gender' => Gender::Female->value,
            ],
            'primary_guardian' => [
                'first_names' => 'Maria',
                'surname' => 'Shilongo',
            ],
            'academic_year_id' => $firstYear->id,
            'school_class_id' => $schoolClass->id,
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '500.00',
            ],
        ])
        ->assertRedirect();

    $learner = Learner::query()->where('surname', 'Shilongo')->first();
    $archivedApplication = Application::query()->where('academic_year_id', $firstYear->id)->first();
    $formPath = 'applications/'.$archivedApplication->id.'/application-form.pdf';
    Storage::disk('local')->put($formPath, 'archived-application-form');
    $archivedApplication->update(['application_form_path' => $formPath]);

    test()->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2026-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    test()->actingAs($admin)
        ->post('/admin/applications', [
            'learner' => [
                'id' => $learner->id,
                'first_names' => 'Anna',
                'surname' => 'Shilongo',
                'date_of_birth' => '2022-03-12',
                'gender' => Gender::Female->value,
            ],
            'primary_guardian' => [
                'first_names' => 'Maria',
                'surname' => 'Shilongo',
            ],
            'academic_year_id' => $nextYear->id,
            'school_class_id' => $schoolClass->id,
            'is_reregistration' => '1',
            'financial_agreement' => [
                'payment_method' => PaymentMethod::Monthly->value,
                'amount_per_month' => '500.00',
            ],
        ])
        ->assertRedirect();

    $liveApplication = Application::query()->where('academic_year_id', $nextYear->id)->first();
    $archivedInvoice = Invoice::query()->where('application_id', $archivedApplication->id)->tuition()->orderBy('period_start')->first();
    $liveInvoice = Invoice::query()->where('application_id', $liveApplication->id)->tuition()->orderBy('period_start')->first();
    $archivedPayment = Payment::query()->where('learner_id', $learner->id)->first();
    $schoolListItem = LearnerEnrolmentItem::query()->where('application_id', $archivedApplication->id)->first();

    return [
        'admin' => $admin,
        'learner' => $learner->fresh(),
        'archivedApplication' => $archivedApplication->fresh(),
        'liveApplication' => $liveApplication,
        'archivedInvoice' => $archivedInvoice->fresh(),
        'liveInvoice' => $liveInvoice,
        'archivedPayment' => $archivedPayment->fresh(),
        'schoolListItem' => $schoolListItem->fresh(),
    ];
}

it('redirects guests away from archive pages', function () {
    $this->get('/admin/archives/applications')->assertRedirect('/admin/login');
    $this->get('/admin/archives/invoices')->assertRedirect('/admin/login');
    $this->get('/admin/archives/payments')->assertRedirect('/admin/login');
    $this->get('/admin/archives/documents')->assertRedirect('/admin/login');
    $this->get('/admin/archives/school-lists')->assertRedirect('/admin/login');
});

it('lists archived records on management archive pages and hides them from live lists', function () {
    $history = archivedLearnerHistory();

    $this->actingAs($history['admin'])
        ->get('/admin/archives/applications')
        ->assertOk()
        ->assertSee($history['archivedApplication']->application_number)
        ->assertDontSee($history['liveApplication']->application_number);

    $this->actingAs($history['admin'])
        ->get('/admin/applications')
        ->assertOk()
        ->assertSee($history['liveApplication']->application_number)
        ->assertDontSee($history['archivedApplication']->application_number);

    $this->actingAs($history['admin'])
        ->get('/admin/archives/invoices')
        ->assertOk()
        ->assertSee($history['learner']->full_name);

    $this->actingAs($history['admin'])
        ->get('/admin/archives/invoices/'.$history['archivedInvoice']->id)
        ->assertOk()
        ->assertSee($history['archivedInvoice']->description);

    $this->actingAs($history['admin'])
        ->get('/admin/invoices')
        ->assertOk()
        ->assertSee($history['liveInvoice']->description)
        ->assertDontSee($history['archivedInvoice']->description);

    $this->actingAs($history['admin'])
        ->get('/admin/archives/payments')
        ->assertOk()
        ->assertSee('N$ '.$history['archivedPayment']->amount);

    $this->actingAs($history['admin'])
        ->get('/admin/payments')
        ->assertOk()
        ->assertDontSee('N$ '.$history['archivedPayment']->amount);

    $this->actingAs($history['admin'])
        ->get('/admin/archives/documents')
        ->assertOk()
        ->assertSee($history['archivedApplication']->application_number)
        ->assertSee('Parent ID')
        ->assertSee('Child birth certificate')
        ->assertSee('Download PDF');

    $this->actingAs($history['admin'])
        ->get('/admin/archives/school-lists')
        ->assertOk()
        ->assertSee($history['learner']->full_name);

    $this->actingAs($history['admin'])
        ->get('/admin/school-lists?completion=all')
        ->assertOk()
        ->assertSee(route('admin.school-lists.show', $history['liveApplication']), false)
        ->assertDontSee(route('admin.school-lists.show', $history['archivedApplication']), false);
});

it('shows archived records as view only', function () {
    $history = archivedLearnerHistory();

    $this->actingAs($history['admin'])
        ->get('/admin/archives/applications/'.$history['archivedApplication']->id)
        ->assertOk()
        ->assertSee($history['archivedApplication']->application_number)
        ->assertDontSee('Delete')
        ->assertDontSee(route('admin.applications.edit', $history['archivedApplication']), false);

    $this->actingAs($history['admin'])
        ->get('/admin/archives/invoices/'.$history['archivedInvoice']->id)
        ->assertOk()
        ->assertSee($history['archivedInvoice']->description)
        ->assertDontSee('Record payment');

    $this->actingAs($history['admin'])
        ->get('/admin/archives/payments/'.$history['archivedPayment']->id)
        ->assertOk()
        ->assertSee('Download receipt')
        ->assertDontSee('Reverse payment');

    $this->actingAs($history['admin'])
        ->get('/admin/payments/'.$history['archivedPayment']->id.'/receipt')
        ->assertOk()
        ->assertDownload(str_replace('/', '-', (string) $history['archivedPayment']->reference).'-receipt.pdf');

    $this->actingAs($history['admin'])
        ->get('/admin/archives/school-lists/'.$history['archivedApplication']->id)
        ->assertOk()
        ->assertSee('View only')
        ->assertDontSee('Save');
});

it('returns not found for live write and show urls of archived records', function () {
    $history = archivedLearnerHistory();

    $this->actingAs($history['admin'])
        ->get('/admin/applications/'.$history['archivedApplication']->id)
        ->assertNotFound();

    $this->actingAs($history['admin'])
        ->get('/admin/applications/'.$history['archivedApplication']->id.'/edit')
        ->assertNotFound();

    $this->actingAs($history['admin'])
        ->delete('/admin/applications/'.$history['archivedApplication']->id)
        ->assertNotFound();

    $this->actingAs($history['admin'])
        ->get('/admin/invoices/'.$history['archivedInvoice']->id)
        ->assertNotFound();

    $this->actingAs($history['admin'])
        ->get('/admin/payments/'.$history['archivedPayment']->id)
        ->assertNotFound();

    $this->actingAs($history['admin'])
        ->post('/admin/payments/'.$history['archivedPayment']->id.'/reverse')
        ->assertNotFound();

    $this->actingAs($history['admin'])
        ->get('/admin/school-lists/'.$history['archivedApplication']->id)
        ->assertNotFound();

    $this->actingAs($history['admin'])
        ->patch('/admin/learner-enrolment-items/'.$history['schoolListItem']->id, [
            'status' => LearnerEnrolmentItemStatus::Paid->value,
        ])
        ->assertNotFound();
});

it('still downloads documents that belong to an archived application', function () {
    $history = archivedLearnerHistory();

    $this->actingAs($history['admin'])
        ->get(route('admin.applications.documents.application-form', $history['archivedApplication']))
        ->assertOk()
        ->assertDownload($history['archivedApplication']->application_number.'-application-form.pdf');
});

it('lists an archived application that only has a parent ID or birth certificate', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $parentIdPath = 'applications/1/parent-id.jpg';
    $birthCertificatePath = 'applications/1/birth-certificate.pdf';
    Storage::disk('local')->put($parentIdPath, 'parent-id');
    Storage::disk('local')->put($birthCertificatePath, 'birth-certificate');

    $application = Application::factory()->create([
        'application_number' => 'TALEM-2026-0099',
        'archived_at' => now(),
        'parent_id_document_path' => $parentIdPath,
        'birth_certificate_path' => $birthCertificatePath,
    ]);

    $this->actingAs($admin)
        ->get('/admin/archives/documents')
        ->assertOk()
        ->assertSee('TALEM-2026-0099')
        ->assertSee('Parent ID')
        ->assertSee('Child birth certificate')
        ->assertSee(route('admin.applications.documents.parent-id', $application), false)
        ->assertSee(route('admin.applications.documents.birth-certificate', $application), false);

    $this->actingAs($admin)
        ->get(route('admin.applications.documents.parent-id', $application))
        ->assertDownload('TALEM-2026-0099-parent-id.jpg');
});
