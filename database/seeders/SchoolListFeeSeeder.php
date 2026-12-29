<?php

namespace Database\Seeders;

use App\Models\SchoolListFee;
use Illuminate\Database\Seeder;

class SchoolListFeeSeeder extends Seeder
{
    /**
     * Seed the six invoice charges that used to live on the enrolment checklist.
     */
    public function run(): void
    {
        foreach ($this->fees() as $fee) {
            SchoolListFee::query()->updateOrCreate(
                ['code' => $fee['code']],
                $fee,
            );
        }
    }

    /**
     * @return list<array{
     *     code: string,
     *     name: string,
     *     amount: string,
     *     reregistration_amount: string|null,
     *     sort_order: int,
     *     is_active: bool
     * }>
     */
    protected function fees(): array
    {
        return [
            [
                'code' => 'registration_fee',
                'name' => 'Registration fee',
                'amount' => '100.00',
                'reregistration_amount' => '50.00',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'code' => 'development_fund',
                'name' => 'School development fund',
                'amount' => '200.00',
                'reregistration_amount' => null,
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'code' => 'stationery',
                'name' => 'Stationery',
                'amount' => '500.00',
                'reregistration_amount' => null,
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'code' => 'ink_contribution',
                'name' => 'Ink contribution',
                'amount' => '150.00',
                'reregistration_amount' => null,
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'code' => 'school_uniform',
                'name' => 'School uniform',
                'amount' => '200.00',
                'reregistration_amount' => null,
                'sort_order' => 5,
                'is_active' => true,
            ],
            [
                'code' => 'school_tracksuit',
                'name' => 'School tracksuit',
                'amount' => '600.00',
                'reregistration_amount' => null,
                'sort_order' => 6,
                'is_active' => true,
            ],
        ];
    }
}
