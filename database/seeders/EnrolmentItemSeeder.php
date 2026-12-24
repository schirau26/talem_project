<?php

namespace Database\Seeders;

use App\Enums\EnrolmentItemKind;
use App\Enums\Gender;
use App\Models\EnrolmentItem;
use Illuminate\Database\Seeder;

class EnrolmentItemSeeder extends Seeder
{
    /**
     * Seed the school-list catalog used at registration and re-registration.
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
                'code' => 'registration_fee',
                'name' => 'Registration fee',
                'kind' => EnrolmentItemKind::Paid,
                'amount' => '100.00',
                'reregistration_amount' => '50.00',
                'gender' => null,
                'term_number' => null,
                'description' => 'N$ 100 for a new registration, or N$ 50 for re-registration.',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'code' => 'development_fund',
                'name' => 'School development fund',
                'kind' => EnrolmentItemKind::Paid,
                'amount' => '200.00',
                'reregistration_amount' => null,
                'gender' => null,
                'term_number' => null,
                'description' => null,
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'code' => 'ink_contribution',
                'name' => 'Ink contribution',
                'kind' => EnrolmentItemKind::Paid,
                'amount' => '150.00',
                'reregistration_amount' => null,
                'gender' => null,
                'term_number' => null,
                'description' => 'Per year',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'code' => 'school_shirt',
                'name' => 'School shirt',
                'kind' => EnrolmentItemKind::Paid,
                'amount' => '200.00',
                'reregistration_amount' => null,
                'gender' => null,
                'term_number' => null,
                'description' => 'White shirt bought from school.',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'code' => 'school_tracksuit',
                'name' => 'School tracksuit',
                'kind' => EnrolmentItemKind::Paid,
                'amount' => '600.00',
                'reregistration_amount' => null,
                'gender' => null,
                'term_number' => null,
                'description' => 'Bought from school.',
                'sort_order' => 5,
                'is_active' => true,
            ],
            [
                'code' => 'stationery_fee',
                'name' => 'Stationery fee',
                'kind' => EnrolmentItemKind::Paid,
                'amount' => '500.00',
                'reregistration_amount' => null,
                'gender' => null,
                'term_number' => null,
                'description' => 'Per year',
                'sort_order' => 6,
                'is_active' => true,
            ],
            [
                'code' => 'toiletries_term_1',
                'name' => 'Term 1 toiletries',
                'kind' => EnrolmentItemKind::Received,
                'amount' => null,
                'reregistration_amount' => null,
                'gender' => null,
                'term_number' => 1,
                'description' => 'Pine gel 1 litre, dishwashing liquid 750 ml, toilet paper 6 rolls.',
                'sort_order' => 7,
                'is_active' => true,
            ],
            [
                'code' => 'toiletries_term_2',
                'name' => 'Term 2 toiletries',
                'kind' => EnrolmentItemKind::Received,
                'amount' => null,
                'reregistration_amount' => null,
                'gender' => null,
                'term_number' => 2,
                'description' => 'Pine gel 1 litre, dishwashing liquid 750 ml, toilet paper 6 rolls.',
                'sort_order' => 8,
                'is_active' => true,
            ],
            [
                'code' => 'toiletries_term_3',
                'name' => 'Term 3 toiletries',
                'kind' => EnrolmentItemKind::Received,
                'amount' => null,
                'reregistration_amount' => null,
                'gender' => null,
                'term_number' => 3,
                'description' => 'Pine gel 1 litre, dishwashing liquid 750 ml, toilet paper 6 rolls.',
                'sort_order' => 9,
                'is_active' => true,
            ],
            [
                'code' => 'bow_tie',
                'name' => 'Bow tie',
                'kind' => EnrolmentItemKind::Received,
                'amount' => null,
                'reregistration_amount' => null,
                'gender' => null,
                'term_number' => null,
                'description' => 'Buy from school.',
                'sort_order' => 10,
                'is_active' => true,
            ],
            [
                'code' => 'girls_skirt',
                'name' => 'Navy-blue skirt',
                'kind' => EnrolmentItemKind::Received,
                'amount' => null,
                'reregistration_amount' => null,
                'gender' => Gender::Female,
                'term_number' => null,
                'description' => null,
                'sort_order' => 11,
                'is_active' => true,
            ],
            [
                'code' => 'girls_socks',
                'name' => 'White socks',
                'kind' => EnrolmentItemKind::Received,
                'amount' => null,
                'reregistration_amount' => null,
                'gender' => Gender::Female,
                'term_number' => null,
                'description' => null,
                'sort_order' => 12,
                'is_active' => true,
            ],
            [
                'code' => 'girls_jersey',
                'name' => 'Royal blue jersey',
                'kind' => EnrolmentItemKind::Received,
                'amount' => null,
                'reregistration_amount' => null,
                'gender' => Gender::Female,
                'term_number' => null,
                'description' => null,
                'sort_order' => 13,
                'is_active' => true,
            ],
            [
                'code' => 'boys_shorts_trousers',
                'name' => 'Navy-blue short or trousers',
                'kind' => EnrolmentItemKind::Received,
                'amount' => null,
                'reregistration_amount' => null,
                'gender' => Gender::Male,
                'term_number' => null,
                'description' => null,
                'sort_order' => 14,
                'is_active' => true,
            ],
            [
                'code' => 'boys_socks',
                'name' => 'Grey socks',
                'kind' => EnrolmentItemKind::Received,
                'amount' => null,
                'reregistration_amount' => null,
                'gender' => Gender::Male,
                'term_number' => null,
                'description' => null,
                'sort_order' => 15,
                'is_active' => true,
            ],
            [
                'code' => 'boys_jersey',
                'name' => 'Royal blue jersey',
                'kind' => EnrolmentItemKind::Received,
                'amount' => null,
                'reregistration_amount' => null,
                'gender' => Gender::Male,
                'term_number' => null,
                'description' => null,
                'sort_order' => 16,
                'is_active' => true,
            ],
        ];
    }
}
