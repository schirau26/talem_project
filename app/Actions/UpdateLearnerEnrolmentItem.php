<?php

namespace App\Actions;

use App\Enums\LearnerEnrolmentItemStatus;
use App\Models\LearnerEnrolmentItem;
use App\Models\User;

class UpdateLearnerEnrolmentItem
{
    /**
     * Mark a school-list item as paid, received, or outstanding again.
     *
     * @param  array{status: string, notes?: string|null}  $data
     */
    public function handle(LearnerEnrolmentItem $learnerEnrolmentItem, array $data, ?User $user = null): LearnerEnrolmentItem
    {
        $status = LearnerEnrolmentItemStatus::from($data['status']);

        $learnerEnrolmentItem->update([
            'status' => $status,
            'notes' => $data['notes'] ?? null,
            'recorded_on' => $status === LearnerEnrolmentItemStatus::Outstanding ? null : today(),
            'recorded_by_user_id' => $status === LearnerEnrolmentItemStatus::Outstanding ? null : $user?->id,
        ]);

        return $learnerEnrolmentItem->refresh();
    }
}
