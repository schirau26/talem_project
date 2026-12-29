<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password',
            ],
        );

        Setting::setValue('site_name', 'Talem');
        Setting::setValue('support_email', 'info@talem.co.za');

        $this->call([
            ClearApplicationAndFinanceSeeder::class,
            AcademicYearSeeder::class,
            SchoolClassSeeder::class,
            ReceivedPaymentMethodSeeder::class,
            FeeScheduleSeeder::class,
            SchoolListFeeSeeder::class,
            EnrolmentItemSeeder::class,
        ]);
    }
}
