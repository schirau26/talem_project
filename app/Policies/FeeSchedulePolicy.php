<?php

namespace App\Policies;

use App\Models\FeeSchedule;
use App\Models\User;

class FeeSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, FeeSchedule $feeSchedule): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, FeeSchedule $feeSchedule): bool
    {
        return true;
    }

    public function delete(User $user, FeeSchedule $feeSchedule): bool
    {
        return true;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }

    public function restore(User $user, FeeSchedule $feeSchedule): bool
    {
        return false;
    }

    public function forceDelete(User $user, FeeSchedule $feeSchedule): bool
    {
        return false;
    }
}
