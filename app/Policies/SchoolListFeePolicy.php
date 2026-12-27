<?php

namespace App\Policies;

use App\Models\SchoolListFee;
use App\Models\User;

class SchoolListFeePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, SchoolListFee $schoolListFee): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, SchoolListFee $schoolListFee): bool
    {
        return true;
    }

    public function delete(User $user, SchoolListFee $schoolListFee): bool
    {
        return false;
    }

    public function restore(User $user, SchoolListFee $schoolListFee): bool
    {
        return false;
    }

    public function forceDelete(User $user, SchoolListFee $schoolListFee): bool
    {
        return false;
    }
}
