<?php

namespace Database\Seeders;

use App\Actions\UpdateLearnerEnrolmentItem;
use App\Enums\LearnerEnrolmentItemStatus;
use App\Models\Learner;
use App\Models\LearnerEnrolmentItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class LearnerEnrolmentItemSeeder extends Seeder
{
    /**
     * Mark sample school-list items so staff can see paid, received, and outstanding cases.
     */
    public function run(): void
    {
        $user = User::query()->where('email', 'test@example.com')->first();
        $updateLearnerEnrolmentItem = app(UpdateLearnerEnrolmentItem::class);

        foreach ($this->scenarios() as $scenario) {
            $learner = Learner::query()
                ->where('first_names', $scenario['first_names'])
                ->where('surname', $scenario['surname'])
                ->first();

            if ($learner === null) {
                continue;
            }

            if ($scenario['complete']) {
                $this->markAll($learner, $updateLearnerEnrolmentItem, $user);

                continue;
            }

            foreach ($scenario['codes'] as $code => $status) {
                $item = $this->itemFor($learner, $code);

                if ($item === null) {
                    continue;
                }

                $updateLearnerEnrolmentItem->handle($item, [
                    'status' => $status->value,
                    'notes' => $scenario['note'],
                ], $user);
            }
        }
    }

    /**
     * @return list<array{
     *     first_names: string,
     *     surname: string,
     *     complete: bool,
     *     note: string,
     *     codes: array<string, LearnerEnrolmentItemStatus>
     * }>
     */
    protected function scenarios(): array
    {
        return [
            [
                'first_names' => 'Helvi',
                'surname' => 'Amupolo',
                'complete' => true,
                'note' => 'All school-list items completed.',
                'codes' => [],
            ],
            [
                'first_names' => 'Ben',
                'surname' => 'Shilongo',
                'complete' => false,
                'note' => 'Registration paid. Other items still outstanding.',
                'codes' => [
                    'registration_fee' => LearnerEnrolmentItemStatus::Paid,
                ],
            ],
            [
                'first_names' => 'Cara',
                'surname' => 'Shilongo',
                'complete' => false,
                'note' => 'Term 1 toiletries received.',
                'codes' => [
                    'registration_fee' => LearnerEnrolmentItemStatus::Paid,
                    'toiletries_term_1' => LearnerEnrolmentItemStatus::Received,
                ],
            ],
            [
                'first_names' => 'Lukas',
                'surname' => 'Nghipandulwa',
                'complete' => false,
                'note' => 'Uniform pieces received.',
                'codes' => [
                    'bow_tie' => LearnerEnrolmentItemStatus::Received,
                    'boys_socks' => LearnerEnrolmentItemStatus::Received,
                ],
            ],
        ];
    }

    protected function markAll(Learner $learner, UpdateLearnerEnrolmentItem $updateLearnerEnrolmentItem, ?User $user): void
    {
        $learner->learnerEnrolmentItems()
            ->with('enrolmentItem')
            ->get()
            ->each(function (LearnerEnrolmentItem $item) use ($updateLearnerEnrolmentItem, $user): void {
                $status = $item->enrolmentItem?->kind?->completedStatus();

                if ($status === null) {
                    return;
                }

                $updateLearnerEnrolmentItem->handle($item, [
                    'status' => $status->value,
                    'notes' => 'All school-list items completed.',
                ], $user);
            });
    }

    protected function itemFor(Learner $learner, string $code): ?LearnerEnrolmentItem
    {
        return $learner->learnerEnrolmentItems()
            ->whereHas('enrolmentItem', fn ($query) => $query->where('code', $code))
            ->first();
    }
}
