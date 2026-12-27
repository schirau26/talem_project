<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove the unused payment method code column.
     */
    public function up(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropUnique(['code']);
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropColumn('code');
        });
    }

    /**
     * Restore the unique payment method code column.
     */
    public function down(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->string('code')->nullable()->after('name');
        });
    }
};
