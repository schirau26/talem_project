<?php

namespace Database\Seeders;

use App\Models\ReceivedPaymentMethod;
use Illuminate\Database\Seeder;

class ReceivedPaymentMethodSeeder extends Seeder
{
    /**
     * Seed the received methods the school already uses.
     */
    public function run(): void
    {
        $methods = [
            ['name' => 'Cash', 'requires_reference' => false, 'sort_order' => 1],
            ['name' => 'EFT', 'requires_reference' => true, 'sort_order' => 2],
            ['name' => 'Card', 'requires_reference' => true, 'sort_order' => 3],
            ['name' => 'Ewallet', 'requires_reference' => false, 'sort_order' => 4],
        ];

        foreach ($methods as $method) {
            ReceivedPaymentMethod::query()->updateOrCreate(
                ['name' => $method['name']],
                [
                    'requires_reference' => $method['requires_reference'],
                    'is_active' => true,
                    'sort_order' => $method['sort_order'],
                ],
            );
        }
    }
}
