<?php

use App\Actions\ArchiveLearnerHistory;
use App\Enums\Gender;
use App\Enums\LearnerEnrolmentItemStatus;
use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\LearnerEnrolmentItem;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\SchoolClass;
use App\Models\User;
use Database\Seeders\EnrolmentItemSeeder;
use Illuminate\Support\Facades\Storage;

/**
 * @return array<string, mixed>
 */
function archiveApplicationPayload(
    AcademicYear $academicYear,
    SchoolClass $schoolClass,
    ?Learner $learner = null,
    bool $isReregistration = false,
): array {
    return [
        'learner' => [
            'id' => $learner?->id,
            'first_names' => $learner?->first_names ?? 'Anna',
            'surname' => $learner?->surname ?? 'Shilongo',
            'date_of_birth' => $learner?->date_of_birth?->toDateString() ?? '2022-03-12',
            'gender' => $learner?->gender?->value ?? Gender::Female->value,
        ],
        'primary_guardian' => [
            'first_names' => 'Maria',
            'surname' => 'Shilongo',
        ],
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
        'is_reregistration' => $isReregistration ? '1' : '0',
        'financial_agreement' => [
            'payment_method' => PaymentMethod::Monthly->value,
            'amount_per_month' => '500.00',
            'payment_starts_on' => $academicYear->starts_on?->toDateString() ?? '2027-01-05',
        ],
    ];
}

it('archives last year records when a re-registration is saved', function () {
    $this->seed(EnrolmentItemSeeder::class);
    Storage::fake('local');
    seedReceivedPaymentMethods();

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

    $this->actingAs($admin)
        ->post('/admin/applications', archiveApplicationPayload($firstYear, $schoolClass))
        ->assertRedirect();

    $learner = Learner::query()->where('surname', 'Shilongo')->first();
    $firstApplication = Application::query()->where('academic_year_id', $firstYear->id)->first();
    $formPath = 'applications/'.$firstApplication->id.'/application-form.pdf';
    Storage::disk('local')->put($formPath, 'application-form');
    $firstApplication->update(['application_form_path' => $formPath]);

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2026-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $payment = Payment::query()->where('learner_id', $learner->id)->first();
    $firstInvoice = Invoice::query()->where('application_id', $firstApplication->id)->tuition()->orderBy('period_start')->first();
    $schoolListItem = LearnerEnrolmentItem::query()->where('application_id', $firstApplication->id)->first();

    $this->actingAs($admin)
        ->post('/admin/applications', archiveApplicationPayload($nextYear, $schoolClass, $learner->fresh(), true))
        ->assertRedirect();

    $nextApplication = Application::query()->where('academic_year_id', $nextYear->id)->first();

    expect($firstApplication->fresh()->archived_at)->not->toBeNull()
        ->and($nextApplication->archived_at)->toBeNull()
        ->and($firstInvoice->fresh()->archived_at)->not->toBeNull()
        ->and($schoolListItem->fresh()->archived_at)->not->toBeNull()
        ->and($payment->fresh()->archived_at)->not->toBeNull()
        ->and($firstApplication->fresh()->application_form_path)->toBe($formPath)
        ->and($learner->fresh()->exists)->toBeTrue();

    Storage::disk('local')->assertExists($formPath);

    $this->assertDatabaseHas('learner_enrolment_items', [
        'id' => $schoolListItem->id,
        'status' => LearnerEnrolmentItemStatus::Outstanding->value,
    ]);
});

it('does not archive anything for a first-time application', function () {
    $admin = User::factory()->create();
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->nursery()->create();

    $this->actingAs($admin)
        ->post('/admin/applications', archiveApplicationPayload($academicYear, $schoolClass))
        ->assertRedirect();

    $application = Application::query()->first();

    expect($application->archived_at)->toBeNull();
    expect(Invoice::query()->where('application_id', $application->id)->whereNotNull('archived_at')->count())->toBe(0);
});

it('keeps a payment live when it also paid a current invoice', function () {
    seedReceivedPaymentMethods();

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
    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
        'date_of_birth' => '2022-03-12',
        'gender' => Gender::Female,
    ]);

    $this->actingAs($admin)
        ->post('/admin/applications', archiveApplicationPayload($firstYear, $schoolClass, $learner))
        ->assertRedirect();

    $this->actingAs($admin)
        ->post('/admin/applications', archiveApplicationPayload($nextYear, $schoolClass, $learner->fresh()))
        ->assertRedirect();

    $firstApplication = Application::query()->where('academic_year_id', $firstYear->id)->first();
    $nextApplication = Application::query()->where('academic_year_id', $nextYear->id)->first();
    $firstInvoice = Invoice::query()->where('application_id', $firstApplication->id)->tuition()->orderBy('period_start')->first();
    $nextInvoice = Invoice::query()->where('application_id', $nextApplication->id)->tuition()->orderBy('period_start')->first();

    $payment = Payment::factory()->create([
        'learner_id' => $learner->id,
        'amount' => '1000.00',
        'received_by_user_id' => $admin->id,
    ]);
    PaymentAllocation::factory()->create([
        'payment_id' => $payment->id,
        'invoice_id' => $firstInvoice->id,
        'amount' => '500.00',
    ]);
    PaymentAllocation::factory()->create([
        'payment_id' => $payment->id,
        'invoice_id' => $nextInvoice->id,
        'amount' => '500.00',
    ]);

    app(ArchiveLearnerHistory::class)->handle($nextApplication);

    expect($firstInvoice->fresh()->archived_at)->not->toBeNull()
        ->and($nextInvoice->fresh()->archived_at)->toBeNull()
        ->and($payment->fresh()->archived_at)->toBeNull();
});
