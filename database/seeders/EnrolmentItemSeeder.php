<?php

namespace Database\Seeders;

use App\Enums\EnrolmentItemKind;
use App\Enums\Gender;
use App\Models\EnrolmentItem;
use Illuminate\Database\Seeder;

class EnrolmentItemSeeder extends Seeder
{
    /**
     * Seed the live school-list catalog: Term 1–3 toiletries only.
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
     *     gender: Gender|null,
     *     school_class_id: int|null,
     *     term_number: int|null,
     *     description: string|null,
     *     sort_order: int,
     *     is_active: bool
     * }>
     */
    protected function items(): array
    {
        return [
            [
                'code' => 'toiletries_term_1',
                'name' => 'Term 1 toiletries',
                'kind' => EnrolmentItemKind::Received,
                'amount' => null,
                'reregistration_amount' => null,
                'gender' => null,
                'school_class_id' => null,
                'term_number' => 1,
                'description' => 'Pine gel 1 litre, dishwashing liquid 750 ml, toilet paper 6 rolls.',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'code' => 'toiletries_term_2',
                'name' => 'Term 2 toiletries',
                'kind' => EnrolmentItemKind::Received,
                'amount' => null,
                'reregistration_amount' => null,
                'gender' => null,
                'school_class_id' => null,
                'term_number' => 2,
                'description' => 'Pine gel 1 litre, dishwashing liquid 750 ml, toilet paper 6 rolls.',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'code' => 'toiletries_term_3',
                'name' => 'Term 3 toiletries',
                'kind' => EnrolmentItemKind::Received,
                'amount' => null,
                'reregistration_amount' => null,
                'gender' => null,
                'school_class_id' => null,
                'term_number' => 3,
                'description' => 'Pine gel 1 litre, dishwashing liquid 750 ml, toilet paper 6 rolls.',
                'sort_order' => 3,
                'is_active' => true,
            ],
        ];
    }
}
