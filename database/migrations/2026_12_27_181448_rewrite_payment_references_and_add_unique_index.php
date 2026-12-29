<?php

use App\Actions\AssignLearnerStudentNumber;
use App\Models\Learner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rewrite existing payment references in date order, then keep them unique.
     */
    public function up(): void
    {
        $this->rewriteReferences();

        Schema::table('payments', function (Blueprint $table) {
            $table->unique('reference');
        });
    }

    /**
     * Drop the unique index. Old typed references cannot be restored.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['reference']);
        });
    }

    /**
     * Give each learner's payments EF061/01, EF061/02, and so on.
     */
    protected function rewriteReferences(): void
    {
        $assignLearnerStudentNumber = app(AssignLearnerStudentNumber::class);

        Learner::query()->orderBy('id')->each(function (Learner $learner) use ($assignLearnerStudentNumber): void {
            if (blank($learner->student_number)) {
                $assignLearnerStudentNumber->handle($learner);
                $learner->refresh();
            }

            if (blank($learner->student_number)) {
                return;
            }

            $payments = DB::table('payments')
                ->where('learner_id', $learner->id)
                ->orderBy('paid_on')
                ->orderBy('id')
                ->get(['id']);

            foreach ($payments as $index => $payment) {
                $sequence = $index + 1;
                $suffix = $sequence < 100
                    ? str_pad((string) $sequence, 2, '0', STR_PAD_LEFT)
                    : (string) $sequence;

                DB::table('payments')
                    ->where('id', $payment->id)
                    ->update([
                        'reference' => $learner->student_number.'/'.$suffix,
                    ]);
            }
        });
    }
};
