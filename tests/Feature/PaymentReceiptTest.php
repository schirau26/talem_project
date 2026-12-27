<?php

use App\Actions\AssignLearnerStudentNumber;
use App\Actions\GenerateLearnerInvoices;
use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\FinancialAgreement;
use App\Models\Guardian;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

function enrolledLearnerForReceipt(): array
{
    seedReceivedPaymentMethods();

    $learner = Learner::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);
    $guardian = Guardian::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
    ]);
    $learner->guardians()->attach($guardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);
    $academicYear = AcademicYear::factory()->current()->create([
        'name' => '2027',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-12-31',
    ]);
    $schoolClass = SchoolClass::factory()->nursery()->create();
    $application = Application::factory()->enrolled()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $academicYear->id,
        'school_class_id' => $schoolClass->id,
    ]);
    FinancialAgreement::factory()->create([
        'application_id' => $application->id,
        'payment_method' => PaymentMethod::Monthly,
        'amount_per_month' => '500.00',
        'payment_starts_on' => '2027-01-05',
    ]);

    app(GenerateLearnerInvoices::class)->handle($application->refresh());
    app(AssignLearnerStudentNumber::class)->handle($learner->refresh());

    return [$learner->fresh(), $guardian, $application];
}

function receiptPdfText(string $pdf): string
{
    $text = str_replace("\0", '', $pdf);

    preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $matches);

    foreach ($matches[1] as $stream) {
        $decoded = @gzuncompress($stream);

        if ($decoded === false) {
            $decoded = @gzinflate($stream);
        }

        if (is_string($decoded)) {
            $text .= str_replace("\0", '', $decoded);
        }
    }

    return $text;
}

it('stores a pdf receipt when a payment is recorded', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerForReceipt();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $payment = Payment::query()->first();

    expect($payment->receipt_path)->toBe('payments/'.$payment->id.'/receipt.pdf');
    expect(Storage::disk('local')->exists($payment->receipt_path))->toBeTrue();
    expect(Storage::disk('local')->get($payment->receipt_path))->toStartWith('%PDF');
});

it('shows download receipt on the payment page', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerForReceipt();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $payment = Payment::query()->first();

    $this->actingAs($admin)
        ->get('/admin/payments/'.$payment->id)
        ->assertOk()
        ->assertSee('Download receipt')
        ->assertSee(route('admin.payments.receipt', $payment), false);
});

it('redirects guests away from receipt downloads', function () {
    $payment = Payment::factory()->create([
        'reference' => 'NF001/01',
    ]);

    $this->get('/admin/payments/'.$payment->id.'/receipt')
        ->assertRedirect('/admin/login');
});

it('lets staff download the payment receipt', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerForReceipt();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $payment = Payment::query()->first();

    $this->actingAs($admin)
        ->get('/admin/payments/'.$payment->id.'/receipt')
        ->assertOk()
        ->assertDownload(str_replace('/', '-', $payment->reference).'-receipt.pdf');
});

it('puts the generated reference, learner name, paid items, and total on the receipt', function () {
    $this->travelTo('2027-01-10 07:45:00');
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerForReceipt();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $payment = Payment::query()->first();
    $pdf = Storage::disk('local')->get($payment->receipt_path);
    $text = receiptPdfText($pdf);

    expect($text)
        ->toContain($payment->reference)
        ->toContain('Anna Shilongo')
        ->toContain('January 2027 monthly fee')
        ->toContain('N$500,00')
        ->toContain('10/01/27');
});

it('rebuilds a missing receipt file before download', function () {
    $admin = User::factory()->create();
    [$learner] = enrolledLearnerForReceipt();

    $this->actingAs($admin)
        ->post('/admin/payments', [
            'learner_id' => $learner->id,
            'amount' => '500.00',
            'method' => receivedPaymentMethodId(),
            'paid_on' => '2027-01-10',
            'items' => schoolFeePaymentItems(),
        ])
        ->assertRedirect();

    $payment = Payment::query()->first();
    Storage::disk('local')->delete($payment->receipt_path);

    $this->actingAs($admin)
        ->get('/admin/payments/'.$payment->id.'/receipt')
        ->assertOk()
        ->assertDownload(str_replace('/', '-', $payment->reference).'-receipt.pdf');

    expect(Storage::disk('local')->exists($payment->fresh()->receipt_path))->toBeTrue();
});
