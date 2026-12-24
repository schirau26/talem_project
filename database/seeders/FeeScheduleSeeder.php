<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\FeeSchedule;
use Illuminate\Database\Seeder;

class FeeScheduleSeeder extends Seeder
{
    /**
     * Seed the default fee list for the current academic year.
     */
    public function run(): void
    {
        $academicYear = AcademicYear::query()->where('is_current', true)->first()
            ?? AcademicYear::query()->first();

        if ($academicYear === null) {
            return;
        }

        foreach (PaymentMethod::cases() as $paymentMethod) {
            FeeSchedule::query()->updateOrCreate(
                [
                    'academic_year_id' => $academicYear->id,
                    'school_class_id' => null,
                    'payment_method' => $paymentMethod,
                ],
                [
                    'amount' => $paymentMethod->defaultAmount(),
                    'due_day' => 5,
                    'is_active' => true,
                ],
            );
        }
    }
}
