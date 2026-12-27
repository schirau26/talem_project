<?php

namespace Database\Seeders;

use App\Enums\EnrolmentItemKind;
use App\Models\EnrolmentItem;
use Illuminate\Database\Seeder;

class EnrolmentItemSeeder extends Seeder
{
    /**
     * Seed the live school-list catalog: Term 1-3 Pine Gel, Dishwash, and Toilet Paper 6.
     */
    public function run(): void
    {
        foreach ($this->items() as $item) {
            EnrolmentItem::query()->updateOrCreate(
                ['code' => $item['code']],
                $item,
            );
        }
    }

    /**
     * @return list<array{
     *     code: string,
     *     name: string,
     *     kind: EnrolmentItemKind,
     *     amount: string|null,
     *     reregistration_amount: string|null,
     *     gender: null,
     *     school_class_id: int|null,
     *     term_number: int|null,
     *     description: string|null,
     *     sort_order: int,
     *     is_active: bool
     * }>
     */
    protected function items(): array
    {
        $products = [
            ['code' => 'pine_gel', 'name' => 'Pine Gel'],
            ['code' => 'dishwash', 'name' => 'Dishwash'],
            ['code' => 'toilet_paper_6', 'name' => 'Toilet Paper 6'],
        ];

        $items = [];
        $sortOrder = 1;

        foreach ([1, 2, 3] as $termNumber) {
            foreach ($products as $product) {
                $items[] = [
                    'code' => 'term_'.$termNumber.'_'.$product['code'],
                    'name' => 'Term '.$termNumber.' '.$product['name'],
                    'kind' => EnrolmentItemKind::Received,
                    'amount' => null,
                    'reregistration_amount' => null,
                    'gender' => null,
                    'school_class_id' => null,
                    'term_number' => $termNumber,
                    'description' => null,
                    'sort_order' => $sortOrder,
                    'is_active' => true,
                ];

                $sortOrder++;
            }
        }

        return $items;
    }
}
