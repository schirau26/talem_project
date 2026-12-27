<?php

namespace App\Actions;

use App\Enums\LearnerEnrolmentItemStatus;
use App\Models\EnrolmentItem;
use App\Models\LearnerEnrolmentItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteEnrolmentItem
{
    public function __construct(private GenerateLearnerEnrolmentItems $generateLearnerEnrolmentItems) {}

    /**
     * Remove a catalog item from live lists when no child has received it yet.
     */
    public function handle(EnrolmentItem $enrolmentItem): void
    {
        if ($this->hasLiveReceivedMarks($enrolmentItem)) {
            throw ValidationException::withMessages([
                'enrolment_item' => 'This list item cannot be deleted while a learner has already received it.',
            ]);
        }

        DB::transaction(function () use ($enrolmentItem): void {
            LearnerEnrolmentItem::query()
                ->active()
                ->where('enrolment_item_id', $enrolmentItem->id)
                ->where('status', LearnerEnrolmentItemStatus::Outstanding)
                ->delete();

            if ($enrolmentItem->learnerEnrolmentItems()->exists()) {
                $enrolmentItem->update(['is_active' => false]);

                return;
            }

            $enrolmentItem->delete();
        });

        $this->generateLearnerEnrolmentItems->ensureForApplications();
    }

    public function hasLiveReceivedMarks(EnrolmentItem $enrolmentItem): bool
    {
        return LearnerEnrolmentItem::query()
            ->active()
            ->where('enrolment_item_id', $enrolmentItem->id)
            ->where('status', '!=', LearnerEnrolmentItemStatus::Outstanding)
            ->exists();
    }

    /**
     * Whether changing Applies to would hide a live received mark.
     */
    public function receivedLearnersWouldLoseItem(EnrolmentItem $enrolmentItem, ?int $schoolClassId): bool
    {
        if ($schoolClassId === null) {
            return false;
        }

        return LearnerEnrolmentItem::query()
            ->active()
            ->where('enrolment_item_id', $enrolmentItem->id)
            ->where('status', '!=', LearnerEnrolmentItemStatus::Outstanding)
            ->whereHas('application', function ($query) use ($schoolClassId): void {
                $query->active()->where('school_class_id', '!=', $schoolClassId);
            })
            ->exists();
    }
}
