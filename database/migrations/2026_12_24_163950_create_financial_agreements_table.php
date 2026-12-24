<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('financial_agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('payment_method');
            $table->decimal('amount_per_month', 10, 2)->nullable();
            $table->date('payment_starts_on')->nullable();
            $table->foreignId('signed_by_guardian_id')->nullable()->constrained('guardians')->nullOnDelete();
            $table->date('signed_on')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('financial_agreements');
    }
};
