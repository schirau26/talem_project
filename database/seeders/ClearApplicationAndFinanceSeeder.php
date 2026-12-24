<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\FeeSchedule;
use App\Models\FinancialAgreement;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\LearnerEnrolmentItem;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClearApplicationAndFinanceSeeder extends Seeder
{
    /**
     * Remove admission and finance records so a fresh test set can be seeded.
     *
     * Users, settings, and school classes are left in place.
     */
    public function run(): void
    {
        LearnerEnrolmentItem::query()->delete();
        PaymentAllocation::query()->delete();
        Payment::query()->delete();
        Invoice::query()->delete();
        FinancialAgreement::query()->delete();
        Application::query()->delete();
        DB::table('learner_guardian')->delete();
        Learner::query()->delete();
        Guardian::query()->delete();
        FeeSchedule::query()->delete();
    }
}
