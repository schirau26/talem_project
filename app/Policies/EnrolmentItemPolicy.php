<?php

namespace App\Policies;

use App\Models\EnrolmentItem;
use App\Models\User;

class EnrolmentItemPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, EnrolmentItem $enrolmentItem): bool
    {
        return $enrolmentItem->is_active;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, EnrolmentItem $enrolmentItem): bool
    {
        return $enrolmentItem->is_active;
    }

    public function delete(User $user, EnrolmentItem $enrolmentItem): bool
    {
        return $enrolmentItem->is_active;
    }

    public function restore(User $user, EnrolmentItem $enrolmentItem): bool
    {
        return false;
    }

    public function forceDelete(User $user, EnrolmentItem $enrolmentItem): bool
    {
        return false;
    }
}
