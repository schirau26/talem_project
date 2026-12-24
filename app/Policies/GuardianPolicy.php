<?php

namespace App\Policies;

use App\Models\Guardian;
use App\Models\User;

class GuardianPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Guardian $guardian): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Guardian $guardian): bool
    {
        return true;
    }

    public function delete(User $user, Guardian $guardian): bool
    {
        return true;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }

    public function restore(User $user, Guardian $guardian): bool
    {
        return false;
    }

    public function forceDelete(User $user, Guardian $guardian): bool
    {
        return false;
    }
}
