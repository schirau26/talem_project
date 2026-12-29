<?php

use App\Actions\GenerateSchoolListFeeInvoices;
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
        Schema::table('invoices', function (Blueprint $table) {
            $table->index('application_id');
            $table->dropUnique(['application_id', 'period_start']);
            $table->string('code')->nullable()->after('description');
            $table->unique(['application_id', 'code']);
            $table->index(['application_id', 'period_start']);
        });

        app(GenerateSchoolListFeeInvoices::class)->backfillLiveApplications();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['application_id', 'code']);
            $table->dropIndex(['application_id', 'period_start']);
            $table->dropColumn('code');
            $table->unique(['application_id', 'period_start']);
            $table->dropIndex(['application_id']);
        });
    }
};
