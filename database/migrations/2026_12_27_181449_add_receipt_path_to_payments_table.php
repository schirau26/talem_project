<?php

use App\Actions\GeneratePaymentReceipt;
use App\Models\Payment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Store a receipt PDF path, then build receipts for payments that already exist.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('receipt_path')->nullable()->after('reference');
        });

        $generatePaymentReceipt = app(GeneratePaymentReceipt::class);

        Payment::query()->orderBy('id')->each(function (Payment $payment) use ($generatePaymentReceipt): void {
            $generatePaymentReceipt->handle($payment);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('receipt_path');
        });
    }
};
