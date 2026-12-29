<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Collapse fee schedules to one due-day row per academic year.
     */
    public function up(): void
    {
        $academicYearIds = DB::table('fee_schedules')
            ->distinct()
            ->pluck('academic_year_id');

        foreach ($academicYearIds as $academicYearId) {
            $rows = DB::table('fee_schedules')
                ->where('academic_year_id', $academicYearId)
                ->orderBy('id')
                ->get();

            $keptRow = $rows->first();

            if ($keptRow === null) {
                continue;
            }

            $dueDay = $rows->first(fn (object $row): bool => $row->due_day !== null)?->due_day ?? 5;

            DB::table('fee_schedules')
                ->where('id', $keptRow->id)
                ->update(['due_day' => $dueDay]);

            DB::table('fee_schedules')
                ->where('academic_year_id', $academicYearId)
                ->where('id', '!=', $keptRow->id)
                ->delete();
        }

        DB::table('fee_schedules')
            ->whereNull('due_day')
            ->update(['due_day' => 5]);

        Schema::table('fee_schedules', function (Blueprint $table) {
            $table->unique('academic_year_id');
            $table->dropIndex(['academic_year_id', 'payment_method', 'is_active']);
            $table->dropConstrainedForeignId('school_class_id');
            $table->dropColumn(['payment_method', 'amount', 'is_active']);
            $table->unsignedTinyInteger('due_day')->nullable(false)->change();
        });
    }

    /**
     * Restore the previous priced fee schedule columns.
     *
     * Extra rows deleted while collapsing years cannot be recreated.
     */
    public function down(): void
    {
        Schema::table('fee_schedules', function (Blueprint $table) {
            $table->dropUnique(['academic_year_id']);
            $table->foreignId('school_class_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('payment_method')->default('monthly');
            $table->decimal('amount', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('due_day')->nullable()->change();
            $table->index(['academic_year_id', 'payment_method', 'is_active']);
        });
    }
};
