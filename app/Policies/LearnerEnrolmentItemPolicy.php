<?php

namespace App\Policies;

use App\Models\LearnerEnrolmentItem;
use App\Models\User;

class LearnerEnrolmentItemPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, LearnerEnrolmentItem $learnerEnrolmentItem): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, LearnerEnrolmentItem $learnerEnrolmentItem): bool
    {
        return ! $learnerEnrolmentItem->isArchived();
    }

    public function delete(User $user, LearnerEnrolmentItem $learnerEnrolmentItem): bool
    {
        return false;
    }

    public function restore(User $user, LearnerEnrolmentItem $learnerEnrolmentItem): bool
    {
        return false;
    }

    public function forceDelete(User $user, LearnerEnrolmentItem $learnerEnrolmentItem): bool
    {
        return false;
    }
}
