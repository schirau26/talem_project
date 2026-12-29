<?php

namespace App\Policies;

use App\Models\TermDate;
use App\Models\User;

class TermDatePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, TermDate $termDate): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, TermDate $termDate): bool
    {
        return true;
    }

    public function delete(User $user, TermDate $termDate): bool
    {
        return true;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }

    public function restore(User $user, TermDate $termDate): bool
    {
        return false;
    }

    public function forceDelete(User $user, TermDate $termDate): bool
    {
        return false;
    }
}
